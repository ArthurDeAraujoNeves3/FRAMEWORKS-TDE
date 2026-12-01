import type { Report } from './reports'

/**
 * Gerador mínimo de PDF (A4 paisagem, fontes Helvetica embutidas no leitor),
 * suficiente para os relatórios em tabela da demonstração.
 */

const PAGE_W = 842
const PAGE_H = 595
const MARGIN = 36
const ROW_H = 16
const FONT_SIZE = 8.5

/** Caracteres fora do Latin-1 que existem no WinAnsiEncoding. */
const WIN_ANSI: Record<string, number> = {
  '€': 0x80, '…': 0x85, '‘': 0x91, '’': 0x92, '“': 0x93, '”': 0x94, '•': 0x95, '–': 0x96, '—': 0x97,
}

/** Texto → string literal do PDF (bytes WinAnsi, com escapes). */
function pdfText(text: string): string {
  let out = ''
  for (const char of text) {
    const code = char.codePointAt(0) ?? 63
    let byte = WIN_ANSI[char] ?? (code < 256 && (code < 0x80 || code > 0x9f) ? code : 63)
    if (byte === 0x28 || byte === 0x29 || byte === 0x5c) out += '\\'
    if (byte < 32) byte = 32
    out += String.fromCharCode(byte)
  }
  return `(${out})`
}

/** Largura aproximada de um texto em Helvetica. */
const textWidth = (text: string, size: number, bold = false) => text.length * size * (bold ? 0.56 : 0.5)

function fit(text: string, width: number, size: number, bold = false): string {
  if (textWidth(text, size, bold) <= width) return text
  let cut = text
  while (cut.length > 1 && textWidth(`${cut}…`, size, bold) > width) cut = cut.slice(0, -1)
  return `${cut.trimEnd()}…`
}

export function buildPdf(report: Report): Blob {
  const tableW = PAGE_W - MARGIN * 2
  const cells = (row: (string | number | null)[]) => row.map((c) => (c === null ? '' : String(c)))

  // Largura das colunas proporcional ao conteúdo (com limites)
  const weights = report.columns.map((header, i) => {
    const lengths = report.rows.slice(0, 200).map((r) => cells(r)[i]?.length ?? 0)
    const avg = lengths.length ? lengths.reduce((a, b) => a + b, 0) / lengths.length : 0
    return Math.min(Math.max(header.length, avg, 6), 40)
  })
  const total = weights.reduce((a, b) => a + b, 0)
  const widths = weights.map((w) => (w / total) * tableW)

  const pages: string[] = []
  let ops: string[] = []
  let y = 0

  const text = (x: number, yy: number, value: string, size: number, bold = false, gray = 0) =>
    ops.push(`BT ${gray} g /${bold ? 'F2' : 'F1'} ${size} Tf ${x.toFixed(2)} ${yy.toFixed(2)} Td ${pdfText(value)} Tj ET`)

  const header = () => {
    ops.push(`0.93 0.97 0.9 rg ${MARGIN} ${(y - ROW_H + 4).toFixed(2)} ${tableW} ${ROW_H} re f`)
    let x = MARGIN
    report.columns.forEach((col, i) => {
      text(x + 4, y - 8, fit(col, (widths[i] ?? 0) - 8, FONT_SIZE, true), FONT_SIZE, true)
      x += widths[i] ?? 0
    })
    y -= ROW_H
  }

  const newPage = (first: boolean) => {
    if (!first) pages.push(ops.join('\n'))
    ops = []
    y = PAGE_H - MARGIN
    if (first) {
      text(MARGIN, y - 14, report.title, 16, true)
      text(MARGIN, y - 32, report.description, 10, false, 0.35)
      text(MARGIN, y - 46, `Período: ${report.period}`, 10, false, 0.35)
      y -= 66
    }
    header()
  }

  newPage(true)

  if (report.rows.length === 0) {
    text(MARGIN + 4, y - 12, 'Nenhum registro encontrado no período.', FONT_SIZE, false, 0.4)
    y -= ROW_H
  }

  for (const row of report.rows) {
    if (y - ROW_H < MARGIN + 20) newPage(false)
    let x = MARGIN
    cells(row).forEach((value, i) => {
      text(x + 4, y - 11, fit(value, (widths[i] ?? 0) - 8, FONT_SIZE), FONT_SIZE)
      x += widths[i] ?? 0
    })
    ops.push(`0.88 G 0.5 w ${MARGIN} ${(y - ROW_H + 4).toFixed(2)} m ${MARGIN + tableW} ${(y - ROW_H + 4).toFixed(2)} l S`)
    y -= ROW_H
  }

  const summary = Object.entries(report.summary)
  if (summary.length) {
    if (y - (summary.length + 1) * 14 < MARGIN + 20) newPage(false)
    y -= 12
    for (const [label, value] of summary) {
      text(MARGIN, y - 10, `${label}:`, 9.5, true)
      text(MARGIN + 160, y - 10, String(value), 9.5)
      y -= 14
    }
  }
  pages.push(ops.join('\n'))

  // Montagem do arquivo
  const objects: string[] = []
  const add = (body: string) => objects.push(body) // id = índice + 1
  add('<< /Type /Catalog /Pages 2 0 R >>')
  add('') // Pages, preenchido depois
  add('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>')
  add('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>')

  const pageIds: number[] = []
  const generated = `Bloom · Frequência — gerado em ${new Date().toLocaleString('pt-BR')}`
  pages.forEach((content, index) => {
    const footer = [
      `BT 0.5 g /F1 8 Tf ${MARGIN} ${MARGIN - 14} Td ${pdfText(generated)} Tj ET`,
      `BT 0.5 g /F1 8 Tf ${PAGE_W - MARGIN - 70} ${MARGIN - 14} Td ${pdfText(`Página ${index + 1} de ${pages.length}`)} Tj ET`,
    ].join('\n')
    const stream = `${content}\n${footer}`
    add(`<< /Length ${stream.length} >>\nstream\n${stream}\nendstream`)
    const contentId = objects.length
    add(`<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ${PAGE_W} ${PAGE_H}] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ${contentId} 0 R >>`)
    pageIds.push(objects.length)
  })
  objects[1] = `<< /Type /Pages /Kids [${pageIds.map((id) => `${id} 0 R`).join(' ')}] /Count ${pageIds.length} >>`

  let pdf = '%PDF-1.4\n%\xE2\xE3\xCF\xD3\n'
  const offsets: number[] = []
  objects.forEach((body, i) => {
    offsets.push(pdf.length)
    pdf += `${i + 1} 0 obj\n${body}\nendobj\n`
  })
  const xref = pdf.length
  pdf += `xref\n0 ${objects.length + 1}\n0000000000 65535 f \n`
  pdf += offsets.map((o) => `${String(o).padStart(10, '0')} 00000 n \n`).join('')
  pdf += `trailer\n<< /Size ${objects.length + 1} /Root 1 0 R >>\nstartxref\n${xref}\n%%EOF`

  // Cada caractere da string já é um byte (0–255)
  const bytes = new Uint8Array(pdf.length)
  for (let i = 0; i < pdf.length; i++) bytes[i] = pdf.charCodeAt(i) & 0xff
  return new Blob([bytes], { type: 'application/pdf' })
}
