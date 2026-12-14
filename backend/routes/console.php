<?php

use App\Testing\ConcurrentCommand;
use Illuminate\Console\Application as ConsoleApplication;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// スケジュールの登録場所
Schedule::command('app:daily-notifications')->dailyAt('07:00')->timezone('Asia/Tokyo');

// 同時実行のテスト専用コマンド（テスト以外の環境には登録しない）
if (app()->environment('testing')) {
    ConsoleApplication::starting(fn (ConsoleApplication $artisan) => $artisan->resolve(ConcurrentCommand::class));
}
