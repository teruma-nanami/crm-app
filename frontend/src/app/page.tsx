import { redirect } from "next/navigation";
import { DEFAULT_REDIRECT_PATH } from "@/constants/app";

export default function Home() {
  redirect(DEFAULT_REDIRECT_PATH);
}
