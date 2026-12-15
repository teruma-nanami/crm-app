#!/usr/bin/env bash
# auto-dev のループ。Issue ごとに子の会話（claude -p）を起動してマージまで進める。
#
# 使い方:
#   .claude/skills/auto-dev/scripts/loop.sh                          最初から（次の未完了 Issue を選ぶ）
#   .claude/skills/auto-dev/scripts/loop.sh --resume <session_id> "<回答1行>"
#                                                                    止まった会話を回答つきで再開してループを続ける
#
# 終了コード: 0=全件完了 / 1=ERROR / 2=NEEDS_HUMAN / 3=スクリプトの異常
# 状態: .auto-dev/state.json（最後の結果）、.auto-dev/loop.log（進み具合）
set -u

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../../.." && pwd)"
cd "$ROOT" || exit 3

STATE_DIR="$ROOT/.auto-dev"
STATE_FILE="$STATE_DIR/state.json"
LOG_FILE="$STATE_DIR/loop.log"
mkdir -p "$STATE_DIR"

# 子の会話はスクリプトを環境変数なしで呼べるようにする
export CODEX_REVIEW_MAX_ROUNDS=1

DEFAULT_WAIT=1800   # 利用上限でリセット時刻が読めないときの待ち時間（秒）
EXTRA_WAIT=300      # リセット時刻の後に足す待ち時間（秒）

CLAUDE_ARGS=(
  --output-format json
  --permission-mode acceptEdits
  --allowedTools "Read" "Glob" "Grep" "Agent" "Bash(git *)" "Bash(gh *)" "Bash(make *)" "Bash(docker compose *)" "Bash(npm *)" "Bash(npx *)" "Bash(.claude/skills/*)" "Bash(ls *)" "Bash(cat *)" "Bash(head *)" "Bash(tail *)" "Bash(grep *)" "Bash(find *)" "Bash(sed -n *)" "Bash(jq *)" "Bash(wc *)" "Bash(curl -s http://localhost*)" "Bash(date *)" "Bash(date)" "Bash(echo *)" "Bash(pwd)"
  --disallowedTools "Edit(.claude/**)" "Write(.claude/**)" "Edit(CLAUDE.md)" "Write(CLAUDE.md)" "Edit(AGENTS.md)" "Write(AGENTS.md)"
)

log() {
  # 時刻・Issue 番号・結果
  printf '%s\tissue=%s\t%s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "${1:-}" "${2:-}" >> "$LOG_FILE"
}

write_state() {
  # write_state <issue> <session_id> <result> <reason>
  jq -n --arg issue "$1" --arg sid "$2" --arg result "$3" --arg reason "$4" \
    --arg at "$(date '+%Y-%m-%d %H:%M:%S')" \
    '{issue: $issue, session_id: $sid, result: $result, reason: $reason, updated_at: $at}' > "$STATE_FILE"
}

# 次の Issue を選ぶ。前提 Issue がすべてクローズ済みで番号が最小のものを標準出力へ。
# 戻り値: 0=選べた / 1=未完了なし / 2=未完了はあるが前提が未クローズで選べない
pick_next_issue() {
  local issues open_numbers n deps d state
  issues="$(gh issue list --state open --limit 200 --json number,body)" || return 3
  open_numbers="$(printf '%s' "$issues" | jq -r 'sort_by(.number) | .[].number')"
  [ -z "$open_numbers" ] && return 1
  for n in $open_numbers; do
    # 「## 依存関係」節の「前提Issue」行から #番号 を取り出す
    deps="$(printf '%s' "$issues" | jq -r --argjson n "$n" '
      .[] | select(.number == $n) | .body
      | split("\n")
      | reduce .[] as $l ({in: false, nums: []};
          if ($l | test("^## ")) then .in = ($l | test("^## 依存関係"))
          elif .in and ($l | test("前提Issue")) then .nums += [($l | scan("#([0-9]+)") | .[0])]
          else . end)
      | .nums[]')"
    local ok=1
    for d in $deps; do
      state="$(gh issue view "$d" --json state -q .state 2>/dev/null)" || state=""
      if [ "$state" != "CLOSED" ]; then ok=0; break; fi
    done
    if [ "$ok" = 1 ]; then
      printf '%s\n' "$n"
      return 0
    fi
  done
  return 2
}

# 利用上限のメッセージからリセット時刻（epoch 秒）を読む。読めなければ空。
parse_reset_epoch() {
  local text="$1" epoch hm h m ampm target now
  # epoch 形式（例: "limit reached|1767225600"）
  epoch="$(printf '%s' "$text" | grep -Eo '\|[0-9]{10}' | head -n1 | tr -d '|')"
  if [ -n "$epoch" ]; then printf '%s\n' "$epoch"; return; fi
  # 時刻形式（例: "resets 3pm" / "resets at 3:30 am"）
  hm="$(printf '%s' "$text" | grep -Eio 'resets?( at)? [0-9]{1,2}(:[0-9]{2})? ?(am|pm)' | head -n1)"
  [ -z "$hm" ] && return
  h="$(printf '%s' "$hm" | grep -Eo '[0-9]{1,2}' | head -n1)"
  m="$(printf '%s' "$hm" | grep -Eo ':[0-9]{2}' | tr -d ':')"
  ampm="$(printf '%s' "$hm" | grep -Eio '(am|pm)' | tr 'A-Z' 'a-z')"
  m="${m:-00}"
  h=$((10#$h))
  if [ "$ampm" = "pm" ] && [ "$h" -lt 12 ]; then h=$((h + 12)); fi
  if [ "$ampm" = "am" ] && [ "$h" -eq 12 ]; then h=0; fi
  now="$(date +%s)"
  if target="$(date -j -f '%Y-%m-%d %H:%M:%S' "$(date '+%Y-%m-%d') $(printf '%02d:%s:00' "$h" "$m")" +%s 2>/dev/null)"; then
    :
  else
    target="$(date -d "today $(printf '%02d:%s:00' "$h" "$m")" +%s 2>/dev/null)" || return
  fi
  [ "$target" -le "$now" ] && target=$((target + 86400))
  printf '%s\n' "$target"
}

wait_for_limit_reset() {
  # wait_for_limit_reset <issue> <出力テキスト>
  local epoch now secs
  epoch="$(parse_reset_epoch "$2")"
  now="$(date +%s)"
  if [ -n "$epoch" ] && [ "$epoch" -gt "$now" ]; then
    secs=$((epoch - now + EXTRA_WAIT))
  else
    secs=$DEFAULT_WAIT
  fi
  log "$1" "RATE_LIMIT 待機 ${secs}秒"
  sleep "$secs"
}

is_rate_limited() {
  printf '%s' "$1" | grep -Eiq 'rate.?limit|usage limit|limit reached|too many requests|overloaded|quota'
}

# 子を実行する。結果を CHILD_* に入れる。利用上限のときは待って同じ会話を再開する。
# run_child <issue> new "<プロンプト>" | run_child <issue> resume "<回答>" <session_id>
run_child() {
  local issue="$1" mode="$2" prompt="$3" sid="${4:-}"
  local out rc raw is_err
  CHILD_SID="$sid"; CHILD_RESULT="ERROR"; CHILD_REASON=""
  while :; do
    if [ "$mode" = "resume" ] && [ -n "$sid" ]; then
      out="$(claude -p --resume "$sid" "$prompt" "${CLAUDE_ARGS[@]}" 2>"$STATE_DIR/child.stderr")"; rc=$?
    else
      out="$(claude -p "$prompt" "${CLAUDE_ARGS[@]}" 2>"$STATE_DIR/child.stderr")"; rc=$?
    fi
    raw="$out"
    CHILD_REASON="$(printf '%s' "$out" | jq -r '.result // empty' 2>/dev/null)"
    is_err="$(printf '%s' "$out" | jq -r '.is_error // false' 2>/dev/null)"
    local new_sid
    new_sid="$(printf '%s' "$out" | jq -r '.session_id // empty' 2>/dev/null)"
    [ -n "$new_sid" ] && { sid="$new_sid"; CHILD_SID="$sid"; }

    if [ "$rc" -ne 0 ] || [ "$is_err" = "true" ]; then
      if is_rate_limited "$raw $CHILD_REASON $(cat "$STATE_DIR/child.stderr" 2>/dev/null)"; then
        wait_for_limit_reset "$issue" "$raw $CHILD_REASON $(cat "$STATE_DIR/child.stderr" 2>/dev/null)"
        # 同じ会話を再開する（session_id がなければ最初から）
        if [ -n "$sid" ]; then mode="resume"; prompt="利用上限が解除されました。中断した工程から続けてください。"; fi
        continue
      fi
      CHILD_RESULT="ERROR"
      [ -z "$CHILD_REASON" ] && CHILD_REASON="claude -p が失敗しました（終了コード ${rc}）: $(head -c 2000 "$STATE_DIR/child.stderr" 2>/dev/null)"
      return
    fi

    # 最後の非空行から結果を読む
    local last
    last="$(printf '%s\n' "$CHILD_REASON" | grep -v '^[[:space:]]*$' | tail -n1)"
    case "$last" in
      "RESULT: MERGED")      CHILD_RESULT="MERGED" ;;
      "RESULT: NEEDS_HUMAN") CHILD_RESULT="NEEDS_HUMAN" ;;
      "RESULT: ERROR")       CHILD_RESULT="ERROR" ;;
      *) CHILD_RESULT="ERROR"; CHILD_REASON="結果の行（RESULT: ...）が出力の最後にありません。"$'\n'"$CHILD_REASON" ;;
    esac
    return
  done
}

# 子の結果に応じて state を書く。続行してよければ 0、止まるなら終了コードを RC に入れて 1。
handle_result() {
  local issue="$1"
  log "$issue" "$CHILD_RESULT session=$CHILD_SID"
  case "$CHILD_RESULT" in
    MERGED) return 0 ;;
    NEEDS_HUMAN) write_state "$issue" "$CHILD_SID" "NEEDS_HUMAN" "$CHILD_REASON"; RC=2; return 1 ;;
    *)           write_state "$issue" "$CHILD_SID" "ERROR" "$CHILD_REASON"; RC=1; return 1 ;;
  esac
}

main_loop() {
  local issue rc
  while :; do
    issue="$(pick_next_issue)"; rc=$?
    case "$rc" in
      0) ;;
      1) write_state "" "" "ALL_DONE" "全件完了"; log "-" "ALL_DONE"; exit 0 ;;
      2) write_state "" "" "ERROR" "未完了の Issue はあるが、前提 Issue が未クローズで次に進めません。"; log "-" "ERROR 前提未クローズ"; exit 1 ;;
      *) write_state "" "" "ERROR" "gh issue list / view に失敗しました。"; log "-" "ERROR gh 失敗"; exit 1 ;;
    esac
    log "$issue" "START"
    run_child "$issue" new "Issue #${issue} を .claude/skills/auto-dev/issue.md に従って進めてください。最後の行は RESULT: MERGED / RESULT: NEEDS_HUMAN / RESULT: ERROR のいずれかにしてください。"
    handle_result "$issue" || exit "$RC"
  done
}

RC=1
if [ "${1:-}" = "--resume" ]; then
  if [ $# -ne 3 ]; then
    echo "使い方: loop.sh --resume <session_id> \"<回答1行>\"" >&2
    exit 3
  fi
  RESUME_SID="$2"
  RESUME_ANSWER="$3"
  RESUME_ISSUE="$(jq -r '.issue // ""' "$STATE_FILE" 2>/dev/null)"
  log "$RESUME_ISSUE" "RESUME session=$RESUME_SID"
  run_child "$RESUME_ISSUE" resume "$RESUME_ANSWER" "$RESUME_SID"
  handle_result "$RESUME_ISSUE" || exit "$RC"
fi
main_loop
