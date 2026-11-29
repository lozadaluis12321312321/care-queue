// Converts the markdown deliverables in ../docs to .docx files in ../docs/word
const fs = require('fs');
const path = require('path');
const { marked } = require('marked');
const {
  Document, Packer, Paragraph, TextRun, HeadingLevel, Table, TableRow, TableCell,
  WidthType, AlignmentType, BorderStyle, ShadingType, Footer, PageNumber,
} = require('docx');

const BLUE = '2563EB', DARK = '0F172A', MUTED = '64748B', LIGHT = 'EFF6FF', BORDER = 'CBD5E1';
const FONT = 'Calibri';

const decode = (s) => s.replace(/&amp;/g, '&').replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&quot;/g, '"').replace(/&#39;/g, "'");

// inline tokens -> TextRun[]
function runs(tokens, base = {}) {
  const out = [];
  for (const t of tokens || []) {
    switch (t.type) {
      case 'strong': out.push(...runs(t.tokens, { ...base, bold: true })); break;
      case 'em': out.push(...runs(t.tokens, { ...base, italics: true })); break;
      case 'codespan': out.push(new TextRun({ text: decode(t.text), font: 'Consolas', color: BLUE, size: base.size, shading: { type: ShadingType.CLEAR, fill: LIGHT } })); break;
      case 'link': out.push(new TextRun({ text: decode(t.text), color: BLUE, underline: {}, ...base })); break;
      case 'br': out.push(new TextRun({ text: '', break: 1 })); break;
      case 'html': if (/<br\s*\/?>/i.test(t.text)) out.push(new TextRun({ text: '', break: 1 })); break;
      case 'escape':
      case 'text':
        if (t.tokens) out.push(...runs(t.tokens, base));
        else out.push(new TextRun({ text: decode(t.text), font: FONT, ...base }));
        break;
      default: if (t.text) out.push(new TextRun({ text: decode(t.raw || t.text), font: FONT, ...base }));
    }
  }
  return out;
}

const cellBorder = { style: BorderStyle.SINGLE, size: 4, color: BORDER };
const borders = { top: cellBorder, bottom: cellBorder, left: cellBorder, right: cellBorder };

function table(tok) {
  const header = new TableRow({
    tableHeader: true,
    children: tok.header.map((c) => new TableCell({
      borders, shading: { type: ShadingType.CLEAR, fill: BLUE },
      margins: { top: 80, bottom: 80, left: 120, right: 120 },
      children: [new Paragraph({ children: runs(c.tokens, { bold: true, color: 'FFFFFF', size: 20 }) })],
    })),
  });
  const rows = tok.rows.map((r, i) => new TableRow({
    children: r.map((c) => new TableCell({
      borders, shading: { type: ShadingType.CLEAR, fill: i % 2 ? 'F8FAFC' : 'FFFFFF' },
      margins: { top: 80, bottom: 80, left: 120, right: 120 },
      children: [new Paragraph({ children: runs(c.tokens, { size: 20 }) })],
    })),
  }));
  return [new Table({ width: { size: 100, type: WidthType.PERCENTAGE }, rows: [header, ...rows] }), new Paragraph({ text: '' })];
}

function list(tok, level = 0) {
  const out = [];
  tok.items.forEach((item, idx) => {
    const inline = [];
    const nested = [];
    for (const t of item.tokens) {
      if (t.type === 'list') nested.push(t);
      else if (t.type === 'text' || t.type === 'paragraph') inline.push(...runs(t.tokens));
    }
    const prefix = tok.ordered ? `${(tok.start || 1) + idx}.  ` : '•  ';
    out.push(new Paragraph({
      children: [new TextRun({ text: prefix, font: FONT, color: BLUE, bold: true }), ...inline],
      indent: { left: 720 + level * 360, hanging: 360 }, spacing: { after: 80 },
    }));
    nested.forEach((n) => out.push(...list(n, level + 1)));
  });
  return out;
}

function blocks(tokens) {
  const out = [];
  for (const t of tokens) {
    switch (t.type) {
      case 'heading': {
        const lvl = [HeadingLevel.TITLE, HeadingLevel.HEADING_1, HeadingLevel.HEADING_2, HeadingLevel.HEADING_3][Math.min(t.depth, 4) - 1];
        out.push(new Paragraph({ heading: lvl, children: runs(t.tokens), spacing: { before: t.depth === 1 ? 0 : 280, after: 120 } }));
        break;
      }
      case 'paragraph': out.push(new Paragraph({ children: runs(t.tokens), spacing: { after: 120 } })); break;
      case 'blockquote':
        for (const inner of t.tokens) {
          if (inner.type === 'paragraph') out.push(new Paragraph({
            children: runs(inner.tokens, { italics: true, color: '1E3A8A' }),
            indent: { left: 540 }, spacing: { after: 120 },
            border: { left: { style: BorderStyle.SINGLE, size: 18, color: BLUE, space: 12 } },
            shading: { type: ShadingType.CLEAR, fill: LIGHT },
          }));
        }
        break;
      case 'list': out.push(...list(t)); out.push(new Paragraph({ text: '', spacing: { after: 40 } })); break;
      case 'table': out.push(...table(t)); break;
      case 'hr': out.push(new Paragraph({ border: { bottom: { style: BorderStyle.SINGLE, size: 6, color: BORDER } }, spacing: { after: 200 } })); break;
      case 'code': out.push(new Paragraph({ children: [new TextRun({ text: t.text, font: 'Consolas', size: 18 })], shading: { type: ShadingType.CLEAR, fill: 'F1F5F9' }, spacing: { after: 120 } })); break;
      case 'space': break;
      default: if (t.text) out.push(new Paragraph({ text: decode(t.text) }));
    }
  }
  return out;
}

function build(md) {
  const children = blocks(marked.lexer(md));
  return new Document({
    creator: 'Team CareQueue', title: 'CareQueue',
    styles: {
      default: { document: { run: { font: FONT, size: 22, color: DARK } } },
      paragraphStyles: [
        { id: 'Title', name: 'Title', basedOn: 'Normal', run: { size: 44, bold: true, color: BLUE, font: FONT }, paragraph: { spacing: { after: 160 } } },
        { id: 'Heading1', name: 'Heading 1', basedOn: 'Normal', next: 'Normal', quickFormat: true, run: { size: 30, bold: true, color: DARK, font: FONT } },
        { id: 'Heading2', name: 'Heading 2', basedOn: 'Normal', next: 'Normal', quickFormat: true, run: { size: 26, bold: true, color: BLUE, font: FONT } },
        { id: 'Heading3', name: 'Heading 3', basedOn: 'Normal', next: 'Normal', quickFormat: true, run: { size: 23, bold: true, color: MUTED, font: FONT } },
      ],
    },
    sections: [{
      properties: { page: { margin: { top: 1134, bottom: 1134, left: 1134, right: 1134 } } },
      footers: { default: new Footer({ children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [
        new TextRun({ text: 'CareQueue · The Hatch 2026 · Page ', color: MUTED, size: 18 }), new TextRun({ children: [PageNumber.CURRENT], color: MUTED, size: 18 }),
      ] })] }) },
      children,
    }],
  });
}

(async () => {
  const docs = path.join(__dirname, '..', 'docs');
  const outDir = path.join(docs, 'word');
  fs.mkdirSync(outDir, { recursive: true });
  const files = fs.readdirSync(docs).filter((f) => f.endsWith('.md'));
  for (const f of files) {
    const md = fs.readFileSync(path.join(docs, f), 'utf8');
    const buf = await Packer.toBuffer(build(md));
    const out = path.join(outDir, f.replace(/\.md$/, '.docx'));
    fs.writeFileSync(out, buf);
    console.log('wrote', path.relative(docs, out));
  }
})();
