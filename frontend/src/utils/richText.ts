export type RichSegment =
  | { type: 'text'; text: string }
  | { type: 'mention'; text: string; username: string }
  | { type: 'topic'; text: string; name: string }

/**
 * 将正文拆成可渲染片段：@username 与 #话题#
 * 规则对齐后端 App\Support\ContentParser：
 * - @username → [A-Za-z0-9_]{3,30}
 * - #话题#
 */
export function parseRichText(input: string | null | undefined): RichSegment[] {
  const raw = String(input ?? '')
  if (!raw) return []

  const re = /@([A-Za-z0-9_]{3,30})|#([^#\n]{1,50})#/g
  const segments: RichSegment[] = []
  let last = 0
  let m: RegExpExecArray | null

  while ((m = re.exec(raw)) !== null) {
    if (m.index > last) {
      segments.push({ type: 'text', text: raw.slice(last, m.index) })
    }
    if (m[1] != null) {
      segments.push({ type: 'mention', text: m[0], username: m[1] })
    } else if (m[2] != null) {
      segments.push({ type: 'topic', text: m[0], name: m[2].trim() })
    }
    last = m.index + m[0].length
  }

  if (last < raw.length) {
    segments.push({ type: 'text', text: raw.slice(last) })
  }

  return segments
}
