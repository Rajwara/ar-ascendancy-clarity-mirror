import { redirect } from "next/navigation";

/* The project holds only Clarity Mirror: the start address opens version 1. */
export default function Home() {
  redirect("/clarity-mirror");
}
