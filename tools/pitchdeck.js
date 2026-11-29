// Generates ../docs/word/CareQueue-Pitch-Deck.pptx
const path = require('path');
const PptxGenJS = require('pptxgenjs');

const BLUE = '2563EB', DARK_BLUE = '1D4ED8', SOFT = 'EFF6FF', LIGHT = 'DBEAFE', BG = 'F8FAFC';
const TEXT = '0F172A', MUTED = '64748B', BORDER = 'E2E8F0', GREEN = '16A34A', AMBER = 'D97706', WHITE = 'FFFFFF';
const FONT = 'Calibri';

const pptx = new PptxGenJS();
pptx.layout = 'LAYOUT_16x9'; // 10 x 5.625 in
pptx.author = 'Team CareQueue';
pptx.title = 'CareQueue — Pitch Deck';

const W = 10, H = 5.625;
let slideNo = 0;

function base(title, subtitle) {
  const s = pptx.addSlide();
  slideNo++;
  s.background = { color: WHITE };
  // top accent line
  s.addShape(pptx.ShapeType.rect, { x: 0, y: 0, w: W, h: 0.08, fill: { color: BLUE }, line: { color: BLUE } });
  if (title) s.addText(title, { x: 0.5, y: 0.3, w: 9, h: 0.6, fontFace: FONT, fontSize: 26, bold: true, color: TEXT });
  if (subtitle) s.addText(subtitle, { x: 0.5, y: 0.85, w: 9, h: 0.4, fontFace: FONT, fontSize: 13, color: MUTED });
  // footer
  s.addText('CareQueue · The Hatch 2026', { x: 0.5, y: H - 0.4, w: 5, h: 0.3, fontFace: FONT, fontSize: 9, color: MUTED });
  s.addText(String(slideNo), { x: W - 1, y: H - 0.4, w: 0.5, h: 0.3, fontFace: FONT, fontSize: 9, color: MUTED, align: 'right' });
  return s;
}

function card(s, x, y, w, h, opts = {}) {
  s.addShape(pptx.ShapeType.roundRect, { x, y, w, h, rectRadius: 0.08, fill: { color: opts.fill || WHITE }, line: { color: opts.line || BORDER, width: 0.75 } });
}

function stat(s, x, y, w, label, value, color = DARK_BLUE) {
  card(s, x, y, w, 1.05);
  s.addText(label.toUpperCase(), { x: x + 0.15, y: y + 0.1, w: w - 0.3, h: 0.3, fontFace: FONT, fontSize: 8, color: MUTED, bold: true, charSpacing: 1 });
  s.addText(value, { x: x + 0.15, y: y + 0.38, w: w - 0.3, h: 0.55, fontFace: FONT, fontSize: 22, bold: true, color });
}

function bullets(s, items, x, y, w, h, size = 13) {
  s.addText(items.map((t) => ({ text: t, options: { bullet: { code: '25CF' }, breakLine: true } })), {
    x, y, w, h, fontFace: FONT, fontSize: size, color: TEXT, valign: 'top', paraSpaceAfter: 6, bullet: { indent: 14 },
  });
}

// ───────────── 1. Title ─────────────
{
  const s = pptx.addSlide(); slideNo++;
  s.background = { color: WHITE };
  s.addShape(pptx.ShapeType.rect, { x: 0, y: 0, w: W, h: H, fill: { color: SOFT }, line: { color: SOFT } });
  s.addShape(pptx.ShapeType.rect, { x: 0, y: 0, w: 0.25, h: H, fill: { color: BLUE }, line: { color: BLUE } });
  s.addShape(pptx.ShapeType.roundRect, { x: 0.9, y: 1.3, w: 0.75, h: 0.75, rectRadius: 0.12, fill: { color: BLUE }, line: { color: BLUE } });
  s.addText('CQ', { x: 0.9, y: 1.3, w: 0.75, h: 0.75, fontFace: FONT, fontSize: 20, bold: true, color: WHITE, align: 'center', valign: 'middle' });
  s.addText([{ text: 'Care', options: { color: TEXT } }, { text: 'Queue', options: { color: BLUE } }], { x: 1.8, y: 1.25, w: 6, h: 0.85, fontFace: FONT, fontSize: 44, bold: true });
  s.addText('A Digital Clinic Appointment, Queue, and Patient Service Management System', { x: 0.9, y: 2.2, w: 8, h: 0.5, fontFace: FONT, fontSize: 18, color: TEXT });
  s.addText('Know your turn before you leave the house.', { x: 0.9, y: 2.7, w: 8, h: 0.45, fontFace: FONT, fontSize: 15, italic: true, color: DARK_BLUE });
  s.addText('Aquiler, Andrew  ·  Dela Cruz, Angelo  ·  Dela Peña, Jeremy Clyde M.  ·  Minay, Tristan  ·  Lozada, Luis', { x: 0.9, y: 4.3, w: 8.5, h: 0.35, fontFace: FONT, fontSize: 11, color: MUTED });
  s.addText('The Hatch 2026 · Draft Pitch Deck · October 2026', { x: 0.9, y: 4.65, w: 8, h: 0.35, fontFace: FONT, fontSize: 11, color: MUTED });
}

// ───────────── 2. Problem ─────────────
{
  const s = base('The Problem', 'Clinic visits in the Philippines still run on logbooks, number stubs, and guesswork.');
  card(s, 0.5, 1.4, 4.4, 3.5, { fill: SOFT, line: LIGHT });
  s.addText('FOR PATIENTS', { x: 0.7, y: 1.5, w: 4, h: 0.3, fontFace: FONT, fontSize: 10, bold: true, color: BLUE, charSpacing: 1 });
  bullets(s, [
    'Long, uncertain waiting times — often 1 to 3 hours',
    'No idea how many people are ahead',
    'Cannot step out without losing their slot',
    'No reminders — appointments get forgotten',
    'Booking means calling or messaging the clinic repeatedly',
  ], 0.7, 1.85, 4.05, 2.9);
  card(s, 5.1, 1.4, 4.4, 3.5);
  s.addText('FOR CLINIC STAFF', { x: 5.3, y: 1.5, w: 4, h: 0.3, fontFace: FONT, fontSize: 10, bold: true, color: BLUE, charSpacing: 1 });
  bullets(s, [
    'Appointments, walk-ins, and queues tracked in separate places',
    'Double bookings and scheduling conflicts',
    '"Ilan pa po bago ako?" asked all day long',
    'No real-time view of appointment status',
    'Daily and monthly reports tallied by hand for hours',
  ], 5.3, 1.85, 4.05, 2.9);
}

// ───────────── 3. Why now ─────────────
{
  const s = base('Why Now', 'The pieces are in place — patients are online, and digital health is a national priority.');
  const cols = [
    ['Patients are already online', 'Smartphone and mobile-internet use keeps rising. Patients already message clinics on Facebook — they just need a proper tool.'],
    ['National policy is pushing digital health', 'The WHO identifies digital transformation and stronger health information systems as priorities for the Philippines under Universal Health Care.'],
    ['Small clinics are underserved', 'Hospital-grade systems cost ₱100,000+ and take months to set up. Nothing simple and affordable exists for a 1–3 doctor clinic.'],
  ];
  cols.forEach(([t, d], i) => {
    const x = 0.5 + i * 3.1;
    card(s, x, 1.5, 2.9, 3.3);
    s.addShape(pptx.ShapeType.ellipse, { x: x + 0.2, y: 1.7, w: 0.45, h: 0.45, fill: { color: BLUE }, line: { color: BLUE } });
    s.addText(String(i + 1), { x: x + 0.2, y: 1.7, w: 0.45, h: 0.45, fontFace: FONT, fontSize: 14, bold: true, color: WHITE, align: 'center', valign: 'middle' });
    s.addText(t, { x: x + 0.2, y: 2.3, w: 2.5, h: 0.6, fontFace: FONT, fontSize: 14, bold: true, color: TEXT });
    s.addText(d, { x: x + 0.2, y: 2.95, w: 2.5, h: 1.7, fontFace: FONT, fontSize: 11, color: MUTED, valign: 'top' });
  });
}

// ───────────── 4. Solution ─────────────
{
  const s = base('The Solution: CareQueue', 'One platform connecting patients and clinic staff — no app install, works in any phone browser.');
  s.addShape(pptx.ShapeType.roundRect, { x: 0.5, y: 1.45, w: 9, h: 0.9, rectRadius: 0.08, fill: { color: BLUE }, line: { color: BLUE } });
  s.addText('Patients book an appointment or join the queue before arriving, then monitor their turn from their phone. Staff manage appointments, queues, walk-ins, schedules, and reports from one dashboard.', { x: 0.7, y: 1.5, w: 8.6, h: 0.8, fontFace: FONT, fontSize: 13, color: WHITE, valign: 'middle' });
  const steps = ['Book / Join Queue', 'Receive Queue Number', 'Monitor Status', 'Arrive at Clinic', 'Consultation'];
  steps.forEach((t, i) => {
    const x = 0.5 + i * 1.82;
    card(s, x, 2.7, 1.65, 1.1, { fill: SOFT, line: LIGHT });
    s.addText(String(i + 1), { x: x + 0.1, y: 2.75, w: 0.4, h: 0.35, fontFace: FONT, fontSize: 12, bold: true, color: BLUE });
    s.addText(t, { x: x + 0.1, y: 3.1, w: 1.5, h: 0.6, fontFace: FONT, fontSize: 11, bold: true, color: TEXT });
    if (i < steps.length - 1) s.addText('›', { x: x + 1.6, y: 3.0, w: 0.3, h: 0.5, fontFace: FONT, fontSize: 20, color: MUTED, align: 'center' });
  });
  s.addText('Traditional:  Visit / contact clinic → Register → Wait → Check queue → Consultation', { x: 0.5, y: 4.1, w: 9, h: 0.35, fontFace: FONT, fontSize: 11, color: MUTED, italic: true });
  s.addText('CareQueue:  Book online → Queue number → Monitor from phone → Arrive just in time → Consultation', { x: 0.5, y: 4.4, w: 9, h: 0.35, fontFace: FONT, fontSize: 11, color: DARK_BLUE, bold: true });
}

// ───────────── 5. Product — patient ─────────────
{
  const s = base('Product: Patient Side', 'Everything a patient needs, from a phone browser.');
  // phone mock
  s.addShape(pptx.ShapeType.roundRect, { x: 0.7, y: 1.4, w: 2.1, h: 3.7, rectRadius: 0.25, fill: { color: WHITE }, line: { color: TEXT, width: 2 } });
  s.addShape(pptx.ShapeType.roundRect, { x: 0.85, y: 1.6, w: 1.8, h: 1.3, rectRadius: 0.08, fill: { color: BLUE }, line: { color: BLUE } });
  s.addText('YOUR QUEUE NUMBER', { x: 0.85, y: 1.65, w: 1.8, h: 0.25, fontFace: FONT, fontSize: 7, color: LIGHT, align: 'center' });
  s.addText('A004', { x: 0.85, y: 1.9, w: 1.8, h: 0.6, fontFace: FONT, fontSize: 28, bold: true, color: WHITE, align: 'center' });
  s.addText('General Consultation', { x: 0.85, y: 2.5, w: 1.8, h: 0.3, fontFace: FONT, fontSize: 8, color: WHITE, align: 'center' });
  [['Now Serving', 'A002'], ['People Ahead', '2'], ['Est. Wait', '~30 min']].forEach(([l, v], i) => {
    card(s, 0.85, 3.05 + i * 0.65, 1.8, 0.55, { fill: BG });
    s.addText(l, { x: 0.95, y: 3.07 + i * 0.65, w: 1.6, h: 0.22, fontFace: FONT, fontSize: 7, color: MUTED });
    s.addText(v, { x: 0.95, y: 3.27 + i * 0.65, w: 1.6, h: 0.3, fontFace: FONT, fontSize: 12, bold: true, color: DARK_BLUE });
  });
  const feats = [
    ['Account Registration', 'Create and manage a patient account'],
    ['Appointment Booking', 'Pick a service, doctor, date — only free slots are shown'],
    ['Queue Number Generation', 'Instant number after booking or joining'],
    ['Queue Monitoring', 'Live "Now Serving", people ahead, estimated wait'],
    ['Appointment Reminders', 'Notifications before visits and when it\'s your turn'],
    ['History, Cancel & Reschedule', 'Full record of visits; self-service changes'],
  ];
  feats.forEach(([t, d], i) => {
    const col = i % 2, row = Math.floor(i / 2);
    const x = 3.2 + col * 3.2, y = 1.45 + row * 1.2;
    card(s, x, y, 3.0, 1.05);
    s.addShape(pptx.ShapeType.rect, { x, y: y + 0.15, w: 0.06, h: 0.75, fill: { color: BLUE }, line: { color: BLUE } });
    s.addText(t, { x: x + 0.2, y: y + 0.1, w: 2.7, h: 0.35, fontFace: FONT, fontSize: 12, bold: true, color: TEXT });
    s.addText(d, { x: x + 0.2, y: y + 0.45, w: 2.7, h: 0.55, fontFace: FONT, fontSize: 10, color: MUTED, valign: 'top' });
  });
}

// ───────────── 6. Product — staff ─────────────
{
  const s = base('Product: Clinic Staff Side', 'One screen to run the whole day.');
  // dashboard mock
  card(s, 0.5, 1.4, 4.3, 3.6, { fill: BG });
  [['Now Serving', 'A002', BLUE], ['Waiting', '7', AMBER], ['Served Today', '18', GREEN]].forEach(([l, v, c], i) => {
    const x = 0.65 + i * 1.35;
    card(s, x, 1.55, 1.25, 0.8);
    s.addText(l.toUpperCase(), { x: x + 0.08, y: 1.58, w: 1.1, h: 0.22, fontFace: FONT, fontSize: 6, color: MUTED, bold: true });
    s.addText(v, { x: x + 0.08, y: 1.8, w: 1.1, h: 0.5, fontFace: FONT, fontSize: 18, bold: true, color: c });
  });
  s.addShape(pptx.ShapeType.roundRect, { x: 0.65, y: 2.5, w: 4.0, h: 0.5, rectRadius: 0.06, fill: { color: GREEN }, line: { color: GREEN } });
  s.addText('CALL NEXT PATIENT', { x: 0.65, y: 2.5, w: 4.0, h: 0.5, fontFace: FONT, fontSize: 12, bold: true, color: WHITE, align: 'center', valign: 'middle' });
  const rows = [['#', 'Queue', 'Patient', 'Service'], ['1', 'A003', 'Dela Cruz, J.', 'General'], ['2', 'B002', 'Lopez, M.', 'Pediatrics'], ['3', 'A004', 'Walk-in', 'General'], ['4', 'C001', 'Garcia, J.', 'Dental']];
  s.addTable(rows.map((r, i) => r.map((c) => ({ text: c, options: { fontFace: FONT, fontSize: 8, bold: i === 0, color: i === 0 ? MUTED : TEXT, fill: { color: i === 0 ? SOFT : WHITE } } }))), {
    x: 0.65, y: 3.15, w: 4.0, colW: [0.4, 0.8, 1.6, 1.2], border: { type: 'solid', color: BORDER, pt: 0.5 }, rowH: 0.3,
  });
  const feats = [
    ['Appointment Management', 'View, confirm, complete, cancel; assign doctors'],
    ['Queue Management', 'Call Next Patient, mark done, skip, re-queue'],
    ['Walk-in Registration', 'Add arriving patients; print a queue ticket'],
    ['Schedule Management', 'Doctor weekly availability; on-leave toggle'],
    ['Patient History', 'Records visible to authorized staff'],
    ['Reports & Queue Board', 'Daily/monthly reports; live board for the waiting area'],
  ];
  feats.forEach(([t, d], i) => {
    const y = 1.4 + i * 0.6;
    s.addShape(pptx.ShapeType.rect, { x: 5.1, y: y + 0.08, w: 0.06, h: 0.42, fill: { color: BLUE }, line: { color: BLUE } });
    s.addText(t, { x: 5.3, y, w: 4.2, h: 0.3, fontFace: FONT, fontSize: 12, bold: true, color: TEXT });
    s.addText(d, { x: 5.3, y: y + 0.27, w: 4.2, h: 0.3, fontFace: FONT, fontSize: 10, color: MUTED });
  });
}

// ───────────── 7. Demo ─────────────
{
  const s = base('Live Demo', 'Patient, staff, and the waiting room — all looking at the same live queue.');
  const items = [
    ['1', 'Patient books & joins the queue', 'On a phone: pick a service, get queue number A004, watch "People Ahead".'],
    ['2', 'Staff clicks Call Next Patient', 'The waiting-room board updates instantly — and the patient\'s phone shows one fewer person ahead.'],
    ['3', 'Walk-in & reports', 'Register a walk-in in 10 seconds, print the ticket; generate the monthly report in one click.'],
  ];
  items.forEach(([n, t, d], i) => {
    const y = 1.5 + i * 1.1;
    card(s, 0.5, y, 9, 0.95);
    s.addShape(pptx.ShapeType.ellipse, { x: 0.7, y: y + 0.22, w: 0.5, h: 0.5, fill: { color: BLUE }, line: { color: BLUE } });
    s.addText(n, { x: 0.7, y: y + 0.22, w: 0.5, h: 0.5, fontFace: FONT, fontSize: 14, bold: true, color: WHITE, align: 'center', valign: 'middle' });
    s.addText(t, { x: 1.4, y: y + 0.1, w: 7.9, h: 0.35, fontFace: FONT, fontSize: 14, bold: true, color: TEXT });
    s.addText(d, { x: 1.4, y: y + 0.45, w: 7.9, h: 0.45, fontFace: FONT, fontSize: 11, color: MUTED });
  });
  s.addText('[ Insert screenshots of: patient My Queue page · staff Queue Management · public Queue Board ]', { x: 0.5, y: 4.8, w: 9, h: 0.3, fontFace: FONT, fontSize: 10, italic: true, color: AMBER, align: 'center' });
}

// ───────────── 8. Market ─────────────
{
  const s = base('Market Opportunity', 'Outpatient facilities in the Philippines that manage a daily patient queue.');
  const circles = [
    ['TAM', '₱463 M / yr', '≈ 19,300 facilities nationwide', 3.6, LIGHT],
    ['SAM', '₱101 M / yr', '≈ 4,200 clinics in NCR, CALABARZON, Central Luzon', 2.5, '93C5FD'],
    ['SOM', '₱2.9 M / yr', '120 clinics by Year 3', 1.4, BLUE],
  ];
  circles.forEach(([l, v, d, dia, c], i) => {
    const cx = 2.6, cy = 3.25;
    s.addShape(pptx.ShapeType.ellipse, { x: cx - dia / 2, y: cy - dia / 2 + (3.6 - dia) / 2, w: dia, h: dia, fill: { color: c }, line: { color: c } });
  });
  s.addText('TAM', { x: 1.9, y: 1.5, w: 1.4, h: 0.3, fontFace: FONT, fontSize: 11, bold: true, color: DARK_BLUE, align: 'center' });
  s.addText('SAM', { x: 1.9, y: 2.2, w: 1.4, h: 0.3, fontFace: FONT, fontSize: 11, bold: true, color: DARK_BLUE, align: 'center' });
  s.addText('SOM', { x: 1.9, y: 3.3, w: 1.4, h: 0.3, fontFace: FONT, fontSize: 11, bold: true, color: WHITE, align: 'center' });
  circles.forEach(([l, v, d], i) => {
    const y = 1.5 + i * 1.1;
    card(s, 5.0, y, 4.5, 0.95, { fill: i === 2 ? SOFT : WHITE, line: i === 2 ? BLUE : BORDER });
    s.addText(l, { x: 5.2, y: y + 0.1, w: 1, h: 0.35, fontFace: FONT, fontSize: 12, bold: true, color: BLUE });
    s.addText(v, { x: 6.1, y: y + 0.05, w: 3.3, h: 0.45, fontFace: FONT, fontSize: 18, bold: true, color: TEXT });
    s.addText(d, { x: 5.2, y: y + 0.5, w: 4.2, h: 0.4, fontFace: FONT, fontSize: 10, color: MUTED });
  });
  s.addText('Assumes ₱2,000 average revenue per clinic per month. Sources: DOH Health Facility Profiling 2023, PhilHealth accreditation data 2026; private clinic count is a team estimate.', { x: 0.5, y: 4.85, w: 9, h: 0.3, fontFace: FONT, fontSize: 8, color: MUTED, italic: true });
}

// ───────────── 9. Business model ─────────────
{
  const s = base('Business Model', 'Simple monthly subscription per clinic — no hardware, no long contracts.');
  const tiers = [
    ['Basic', '₱999', '/ month', '1 doctor', WHITE],
    ['Standard', '₱1,999', '/ month', '2–3 doctors', SOFT],
    ['Plus', '₱3,499', '/ month', '4+ doctors or multi-branch', WHITE],
  ];
  tiers.forEach(([n, p, per, d, f], i) => {
    const x = 0.5 + i * 3.1;
    card(s, x, 1.5, 2.9, 2.2, { fill: f, line: i === 1 ? BLUE : BORDER });
    s.addText(n.toUpperCase(), { x: x + 0.2, y: 1.6, w: 2.5, h: 0.3, fontFace: FONT, fontSize: 10, bold: true, color: BLUE, charSpacing: 1 });
    s.addText([{ text: p, options: { fontSize: 28, bold: true, color: TEXT } }, { text: ' ' + per, options: { fontSize: 11, color: MUTED } }], { x: x + 0.2, y: 1.95, w: 2.5, h: 0.6, fontFace: FONT });
    s.addText(d, { x: x + 0.2, y: 2.6, w: 2.5, h: 0.3, fontFace: FONT, fontSize: 12, color: TEXT });
    s.addText('All features included · unlimited patients', { x: x + 0.2, y: 2.95, w: 2.5, h: 0.6, fontFace: FONT, fontSize: 10, color: MUTED });
  });
  bullets(s, [
    'One-time onboarding & training: ₱2,500',
    'Optional SMS notification add-on (in-app notifications are free)',
    'Free pilot tier for LGU health centers — aligned with public-health goals',
  ], 0.5, 3.9, 9, 1.0, 12);
}

// ───────────── 10. Competition ─────────────
{
  const s = base('Competitive Landscape', 'Alternatives solve one piece of the problem. CareQueue solves all of it, at a price small clinics can afford.');
  const header = ['', 'Logbook / stubs', 'Messenger / phone', 'Hospital HIS', 'Queue kiosk', 'CareQueue'];
  const rows = [
    ['Remote queue visibility', '✗', '✗', '△', '✗', '✓'],
    ['Online booking with slot validation', '✗', '△', '✓', '✗', '✓'],
    ['Walk-ins in the same queue', '✓', '✗', '△', '✓', '✓'],
    ['Reminders & notifications', '✗', '△', '✓', '✗', '✓'],
    ['Instant daily / monthly reports', '✗', '✗', '✓', '△', '✓'],
    ['No hardware, no app install', '✓', '✓', '✗', '✗', '✓'],
    ['Affordable for a 1–3 doctor clinic', '✓', '✓', '✗', '△', '✓'],
  ];
  const data = [header, ...rows].map((r, ri) => r.map((c, ci) => ({
    text: c,
    options: {
      fontFace: FONT, fontSize: ri === 0 ? 10 : 11, bold: ri === 0 || ci === 0 || ci === 5, align: ci === 0 ? 'left' : 'center',
      color: ri === 0 ? MUTED : c === '✓' ? GREEN : c === '✗' ? 'DC2626' : c === '△' ? AMBER : TEXT,
      fill: { color: ci === 5 ? SOFT : ri === 0 ? BG : WHITE },
    },
  })));
  s.addTable(data, { x: 0.5, y: 1.5, w: 9, colW: [3.0, 1.2, 1.3, 1.2, 1.1, 1.2], border: { type: 'solid', color: BORDER, pt: 0.5 }, rowH: 0.38 });
  s.addText('✓ yes   △ partial / manual   ✗ no', { x: 0.5, y: 4.75, w: 9, h: 0.3, fontFace: FONT, fontSize: 9, color: MUTED });
}

// ───────────── 11. Traction & roadmap ─────────────
{
  const s = base('Traction & Roadmap', 'A working system today; a pilot clinic next.');
  stat(s, 0.5, 1.45, 2.1, 'Status', 'Prototype built', GREEN);
  stat(s, 2.75, 1.45, 2.1, 'Features complete', '14 / 14', GREEN);
  stat(s, 5.0, 1.45, 2.1, 'Pilot clinic', 'In discussion', AMBER);
  stat(s, 7.25, 1.45, 2.25, 'Target Yr-1 clinics', '15', DARK_BLUE);
  const miles = [
    ['Oct 2026', 'Working prototype, canvases, personas, pitch'],
    ['Month 1', 'Pilot live in one partner clinic; staff training'],
    ['Month 3', 'Pilot report: waiting time, no-shows, % online bookings'],
    ['Month 6', 'SMS add-on, multi-branch support; 5 paying clinics'],
    ['Month 12', '15 paying clinics; first LGU health-center deployment'],
  ];
  s.addShape(pptx.ShapeType.line, { x: 0.9, y: 3.35, w: 8.2, h: 0, line: { color: LIGHT, width: 3 } });
  miles.forEach(([t, d], i) => {
    const x = 0.9 + i * 2.05;
    s.addShape(pptx.ShapeType.ellipse, { x: x - 0.12, y: 3.23, w: 0.24, h: 0.24, fill: { color: i === 0 ? GREEN : BLUE }, line: { color: WHITE, width: 1.5 } });
    s.addText(t, { x: x - 0.9, y: 2.8, w: 1.8, h: 0.35, fontFace: FONT, fontSize: 11, bold: true, color: TEXT, align: 'center' });
    s.addText(d, { x: x - 0.9, y: 3.55, w: 1.8, h: 1.1, fontFace: FONT, fontSize: 9.5, color: MUTED, align: 'center', valign: 'top' });
  });
}

// ───────────── 12. Team ─────────────
{
  const s = base('The Team', 'Five IT students building for the clinics in our own communities.');
  const team = [
    ['Andrew Aquiler', 'Project Lead · Business Development'],
    ['Angelo Dela Cruz', 'Product & UX Design'],
    ['Jeremy Clyde M. Dela Peña', 'Full-stack Development · Architecture'],
    ['Tristan Minay', 'Backend · Database · Reports'],
    ['Luis Lozada', 'Frontend · QA · Deployment'],
  ];
  team.forEach(([n, r], i) => {
    const x = 0.5 + i * 1.84;
    card(s, x, 1.6, 1.7, 2.6);
    s.addShape(pptx.ShapeType.ellipse, { x: x + 0.5, y: 1.8, w: 0.7, h: 0.7, fill: { color: LIGHT }, line: { color: LIGHT } });
    s.addText(n.split(' ').map((w) => w[0]).slice(0, 2).join(''), { x: x + 0.5, y: 1.8, w: 0.7, h: 0.7, fontFace: FONT, fontSize: 16, bold: true, color: BLUE, align: 'center', valign: 'middle' });
    s.addText(n, { x: x + 0.1, y: 2.65, w: 1.5, h: 0.6, fontFace: FONT, fontSize: 11, bold: true, color: TEXT, align: 'center' });
    s.addText(r, { x: x + 0.1, y: 3.25, w: 1.5, h: 0.8, fontFace: FONT, fontSize: 9, color: MUTED, align: 'center', valign: 'top' });
  });
  s.addText('[ Adjust roles to match actual responsibilities ]', { x: 0.5, y: 4.4, w: 9, h: 0.3, fontFace: FONT, fontSize: 9, italic: true, color: AMBER, align: 'center' });
}

// ───────────── 13. Ask ─────────────
{
  const s = base('The Ask', 'Help us pilot CareQueue in one clinic — and we\'ll show you how many hours of waiting disappear.');
  const asks = [
    ['A partner clinic', 'A 3-month pilot in a local clinic or health center. We provide the system free during the pilot.'],
    ['Mentorship', 'Guidance on go-to-market with private clinics and LGU health offices.'],
    ['Seed support', '≈ ₱150,000 for hosting, SMS credits, onboarding materials, and travel for clinic demos.'],
  ];
  asks.forEach(([t, d], i) => {
    const x = 0.5 + i * 3.1;
    card(s, x, 1.55, 2.9, 2.0, { fill: i === 0 ? SOFT : WHITE, line: i === 0 ? BLUE : BORDER });
    s.addText(t, { x: x + 0.2, y: 1.7, w: 2.5, h: 0.4, fontFace: FONT, fontSize: 15, bold: true, color: BLUE });
    s.addText(d, { x: x + 0.2, y: 2.15, w: 2.5, h: 1.3, fontFace: FONT, fontSize: 11, color: TEXT, valign: 'top' });
  });
  s.addShape(pptx.ShapeType.roundRect, { x: 0.5, y: 3.8, w: 9, h: 0.9, rectRadius: 0.08, fill: { color: BLUE }, line: { color: BLUE } });
  s.addText('Together, let\'s make "Ilan pa po bago ako?" a question no Filipino patient has to ask again.', { x: 0.7, y: 3.8, w: 8.6, h: 0.9, fontFace: FONT, fontSize: 15, bold: true, color: WHITE, align: 'center', valign: 'middle' });
}

// ───────────── 14. Thank you ─────────────
{
  const s = pptx.addSlide(); slideNo++;
  s.background = { color: BLUE };
  s.addText([{ text: 'Care', options: { color: WHITE } }, { text: 'Queue', options: { color: LIGHT } }], { x: 0.5, y: 1.6, w: 9, h: 0.9, fontFace: FONT, fontSize: 44, bold: true, align: 'center' });
  s.addText('Thank you.', { x: 0.5, y: 2.5, w: 9, h: 0.5, fontFace: FONT, fontSize: 20, color: WHITE, align: 'center' });
  s.addText('Know your turn before you leave the house.', { x: 0.5, y: 3.0, w: 9, h: 0.4, fontFace: FONT, fontSize: 14, italic: true, color: LIGHT, align: 'center' });
  s.addText('Aquiler · Dela Cruz · Dela Peña · Minay · Lozada  ·  The Hatch 2026', { x: 0.5, y: 4.4, w: 9, h: 0.4, fontFace: FONT, fontSize: 11, color: LIGHT, align: 'center' });
}

const out = path.join(__dirname, '..', 'docs', 'word', 'CareQueue-Pitch-Deck.pptx');
pptx.writeFile({ fileName: out }).then((f) => console.log('wrote', f));
