/**
 * Today as "YYYY-MM-DD" in the viewer's time zone. The server only knows its
 * own (UTC), so the page starts from the server's date and corrects itself
 * once it's in the browser.
 */
export function useToday() {
  const today = useState('today', () => localDate())
  onMounted(() => { today.value = localDate() })
  return today
}
