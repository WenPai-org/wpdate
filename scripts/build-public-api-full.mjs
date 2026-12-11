#!/usr/bin/env node
/**
 * WPDate Full Public Static Calendar & Almanac Compiler (Node.js ESM).
 *
 * Compiles zero-compute static artifacts for:
 * - https://api.wpcy.com/date/v1/
 * - https://api.wpcy.net/date/v1/
 *
 * Powered by `lunar-javascript` (MIT) + official `data/holiday-cn-*.json` (MIT).
 * Enforces:
 * 1. 5 anti-dirty-data statutory holiday gates;
 * 2. D1 Restrained modern almanac boundary (strips fetus-god & divination superstition noise);
 * 3. D2 Parameterized 1901-2100 solar-terms & monthly almanac sharding;
 * 4. Honest `pending_announcement` holiday status for unannounced future years;
 * 5. OpenAPI 3.1.0 machine-readable specification + SHA-256 self-verification.
 */

import crypto from 'node:crypto';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import lunarPkg from '../tools/public-api-builder/node_modules/lunar-javascript/index.js';

const { Solar } = lunarPkg;
const __dirname = path.dirname(fileURLToPath(import.meta.url));
const REPO_ROOT = path.resolve(__dirname, '..');

const ENDPOINTS = [
  'https://api.wpcy.com/date/v1',
  'https://api.wpcy.net/date/v1',
];

const WEEKDAY_CN = ['', '星期一', '星期二', '星期三', '星期四', '星期五', '星期六', '星期日'];
const SOLAR_TERM_ORDER = [
  '小寒', '大寒', '立春', '雨水', '惊蛰', '春分',
  '清明', '谷雨', '立夏', '小满', '芒种', '夏至',
  '小暑', '大暑', '立秋', '处暑', '白露', '秋分',
  '寒露', '霜降', '立冬', '小雪', '大雪', '冬至',
];
const BANNED_SUPERSTITION_KEYS = ['taishen', 'fetus_god', '胎神', 'pengzu', '彭祖', 'jiuxing'];

function sha256Hex(buf) {
  return crypto.createHash('sha256').update(buf).digest('hex');
}

function writeAndHash(targetPath, contentStr) {
  const buf = Buffer.from(contentStr, 'utf8');
  fs.mkdirSync(path.dirname(targetPath), { recursive: true });
  fs.writeFileSync(targetPath, buf);
  return { sha256: sha256Hex(buf), bytes: buf.length };
}

function parseYearRange(spec, fallbackStart, fallbackEnd) {
  if (!spec) return [fallbackStart, fallbackEnd];
  const m = String(spec).trim().match(/^(\d{4})(?:-(\d{4}))?$/);
  if (!m) throw new Error(`Invalid year range: ${spec}`);
  const s = Number(m[1]);
  const e = m[2] ? Number(m[2]) : s;
  if (s < 1901 || e > 2100 || s > e) {
    throw new Error(`Year range ${s}-${e} must be within 1901-2100`);
  }
  return [s, e];
}

function validateHolidaySnapshot(raw, expectedYear = null) {
  const year = raw?.year;
  if (!Number.isInteger(year) || year < 2000 || year > 2100) {
    throw new Error(`Invalid year: ${year}`);
  }
  if (expectedYear !== null && year !== expectedYear) {
    throw new Error(`Year mismatch: expected ${expectedYear}, got ${year}`);
  }
  if (!Array.isArray(raw.papers) || raw.papers.length === 0) {
    throw new Error(`Year ${year}: papers must be non-empty`);
  }
  const papers = raw.papers.map((p) => String(p).trim()).filter(Boolean);
  if (!papers.some((p) => /^https?:\/\/([a-z0-9.-]+\.)?gov\.cn\//i.test(p))) {
    throw new Error(`Year ${year}: missing gov.cn official source URL`);
  }
  if (!Array.isArray(raw.days) || raw.days.length < 20 || raw.days.length > 50) {
    throw new Error(`Year ${year}: days length out of [20, 50]`);
  }

  const seen = new Set();
  const days = [];
  const overrides = {};
  let offCount = 0;

  for (const item of raw.days) {
    const ymd = item?.date;
    if (typeof ymd !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(ymd)) {
      throw new Error(`Year ${year}: invalid date ${ymd}`);
    }
    const [yy, mm, dd] = ymd.split('-').map(Number);
    const dt = new Date(Date.UTC(yy, mm - 1, dd));
    if (yy !== year || dt.getUTCFullYear() !== yy || dt.getUTCMonth() + 1 !== mm || dt.getUTCDate() !== dd) {
      throw new Error(`Year ${year}: non-existent calendar date ${ymd}`);
    }
    if (seen.has(ymd)) {
      throw new Error(`Year ${year}: duplicate date ${ymd}`);
    }
    seen.add(ymd);

    const isOff = typeof item.isOffDay === 'boolean' ? item.isOffDay : item.is_off_day;
    if (typeof isOff !== 'boolean') {
      throw new Error(`Year ${year} ${ymd}: isOffDay must be strict boolean`);
    }
    const name = typeof item.name === 'string' ? item.name.trim() : '';
    if (!name) {
      throw new Error(`Year ${year} ${ymd}: empty holiday name`);
    }
    const isoWk = dt.getUTCDay() === 0 ? 7 : dt.getUTCDay();
    if (!isOff && isoWk < 6) {
      throw new Error(`Year ${year} ${ymd}: makeup workday falls on weekday (${isoWk})`);
    }
    if (isOff) offCount += 1;

    const kind = isOff ? 'statutory_holiday' : 'workday_override';
    days.push({ date: ymd, name, isOffDay: isOff, is_off_day: isOff, kind });
  }

  if (offCount < 20) {
    throw new Error(`Year ${year}: statutory off-days ${offCount} < 20`);
  }

  days.sort((a, b) => a.date.localeCompare(b.date));
  for (const d of days) {
    overrides[d.date] = {
      name: d.name,
      isOffDay: d.isOffDay,
      is_off_day: d.is_off_day,
      kind: d.kind,
    };
  }

  const canonicalTokens = days
    .map((d) => `${d.date}:${d.name}:${d.is_off_day ? 1 : 0}`)
    .sort();
  const contentSha = sha256Hex(Buffer.from(`${year}|${canonicalTokens.join(',')}`, 'utf8'));

  return {
    schema_version: '1.0',
    region: 'CN',
    timezone: 'Asia/Shanghai',
    year,
    source: 'holiday-cn',
    published: true,
    papers,
    content_sha256: contentSha,
    overrides,
    days,
  };
}

function buildIcs(days, dtstamp, offOnly = false) {
  const calName = offOnly ? '中国法定放假日（文派日历）' : '中国法定节假日（文派日历）';
  const lines = [
    'BEGIN:VCALENDAR',
    'VERSION:2.0',
    'PRODID:-//WPCY.COM//WPDate Public Calendar v1//CN',
    'CALSCALE:GREGORIAN',
    'METHOD:PUBLISH',
    `X-WR-CALNAME:${calName}`,
    'X-WR-TIMEZONE:Asia/Shanghai',
  ];
  for (const item of days) {
    if (offOnly && !item.is_off_day) continue;
    const [yy, mm, dd] = item.date.split('-').map(Number);
    const startStr = `${String(yy).padStart(4, '0')}${String(mm).padStart(2, '0')}${String(dd).padStart(2, '0')}`;
    const nextDt = new Date(Date.UTC(yy, mm - 1, dd + 1));
    const endStr = `${nextDt.getUTCFullYear()}${String(nextDt.getUTCMonth() + 1).padStart(2, '0')}${String(nextDt.getUTCDate()).padStart(2, '0')}`;
    const summary = item.is_off_day ? `${item.name}（休）` : `${item.name}调休补班（班）`;
    lines.push(
      'BEGIN:VEVENT',
      `UID:cn-${item.date}@api.wpcy.com`,
      `DTSTAMP:${dtstamp}`,
      `DTSTART;VALUE=DATE:${startStr}`,
      `DTEND;VALUE=DATE:${endStr}`,
      `SUMMARY:${summary}`,
      'TRANSP:TRANSPARENT',
      'END:VEVENT'
    );
  }
  lines.push('END:VCALENDAR');
  return `${lines.join('\r\n')}\r\n`;
}

function toIsoShanghai(ymdHms) {
  if (!ymdHms) return null;
  return `${ymdHms.replace(' ', 'T')}+08:00`;
}

function compileSolarTermsYear(year, releaseId, generatedAt) {
  const terms = [];
  const seen = new Set();
  for (let m = 1; m <= 12; m += 1) {
    const daysInMonth = new Date(Date.UTC(year, m, 0)).getUTCDate();
    for (let d = 1; d <= daysInMonth; d += 1) {
      const solar = Solar.fromYmd(year, m, d);
      const lunar = solar.getLunar();
      const termName = lunar.getJieQi();
      if (termName && SOLAR_TERM_ORDER.includes(termName) && !seen.has(termName)) {
        const table = lunar.getJieQiTable();
        const exactSolar = table[termName];
        const ymd = `${year}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
        seen.add(termName);
        terms.push({
          name: termName,
          date: ymd,
          exact_at: exactSolar ? toIsoShanghai(exactSolar.toYmdHms()) : `${ymd}T00:00:00+08:00`,
        });
      }
    }
  }
  terms.sort((a, b) => a.date.localeCompare(b.date));
  return {
    schema_version: '1.0',
    region: 'CN',
    timezone: 'Asia/Shanghai',
    release_id: releaseId,
    generated_at: generatedAt,
    year,
    terms,
  };
}

function compileAlmanacMonth(year, month, yearHolidayMap, releaseId, generatedAt) {
  const daysInMonth = new Date(Date.UTC(year, month, 0)).getUTCDate();
  const yearData = yearHolidayMap.get(year) || null;
  const scheduleStatus = yearData ? 'published' : 'pending_announcement';
  const days = [];

  for (let d = 1; d <= daysInMonth; d += 1) {
    const ymd = `${year}-${String(month).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
    const dt = new Date(Date.UTC(year, month - 1, d));
    const weekday = dt.getUTCDay() === 0 ? 7 : dt.getUTCDay();
    const isWeekend = weekday >= 6;

    const solar = Solar.fromYmd(year, month, d);
    const lunar = solar.getLunar();
    const jqName = lunar.getJieQi() || null;
    const jqTable = jqName ? lunar.getJieQiTable() : null;
    const nextJq = lunar.getNextJieQi(false);
    const prevJq = lunar.getPrevJieQi(true);

    const ov = yearData?.overrides?.[ymd] || null;
    let isWorkday = !isWeekend;
    let isHoliday = false;
    let isMakeup = false;
    let badge = '';
    let holidayName = '';

    if (ov) {
      holidayName = ov.name;
      if (ov.is_off_day) {
        isWorkday = false;
        isHoliday = true;
        badge = '休';
      } else {
        isWorkday = true;
        isMakeup = true;
        badge = '班';
      }
    }

    const rawMonth = lunar.getMonth();
    const isLeap = rawMonth < 0;
    const absMonth = Math.abs(rawMonth);
    const festivals = [
      ...(lunar.getFestivals() || []),
      ...(solar.getFestivals() || []),
    ];

    const hours = lunar.getTimes().slice(0, 12).map((t) => ({ zhi: t.getZhi(), ganzhi: t.getGanZhi(), luck: t.getTianShenLuck() }));
    const nextTermObj = nextJq ? { name: nextJq.getName(), date: nextJq.getSolar().toYmd(), exact_at: toIsoShanghai(nextJq.getSolar().toYmdHms()) } : null;

    const dayRecord = {
      date: ymd,
      weekday,
      weekday_cn: WEEKDAY_CN[weekday],
      holiday: { status: scheduleStatus, is_workday: isWorkday, is_holiday: isHoliday, is_makeup_workday: isMakeup, name: holidayName, badge },
      lunar: {
        year: lunar.getYear(), month: absMonth, day: lunar.getDay(), is_leap_month: isLeap,
        year_ganzhi: lunar.getYearInGanZhi(), month_ganzhi: lunar.getMonthInGanZhi(), day_ganzhi: lunar.getDayInGanZhi(),
        zodiac: lunar.getYearShengXiao(), month_cn: `${lunar.getMonthInChinese()}月`, day_cn: lunar.getDayInChinese(), festivals,
      },
      astronomy: {
        solar_term: jqName,
        solar_term_exact_at: jqName && jqTable?.[jqName] ? toIsoShanghai(jqTable[jqName].toYmdHms()) : null,
        current_term: prevJq ? prevJq.getName() : null,
        next_term: nextTermObj,
        moon_phase: lunar.getYueXiang(),
        phenology: lunar.getWuHou(),
        nine_cold: lunar.getShuJiu() ? lunar.getShuJiu().toFullString() : null,
        dog_days: lunar.getFu() ? lunar.getFu().toFullString() : null,
        constellation: `${solar.getXingZuo()}座`,
      },
      almanac: {
        yi: lunar.getDayYi() || [], ji: lunar.getDayJi() || [],
        chong: lunar.getDayChongDesc(), sha: lunar.getDaySha(),
        twelve_duty: lunar.getZhiXing(), zhi_shen: lunar.getDayTianShen(), hours,
      },
    };

    const serialized = JSON.stringify(dayRecord);
    for (const banned of BANNED_SUPERSTITION_KEYS) {
      if (serialized.includes(`"${banned}"`)) {
        throw new Error(`Superstition field ${banned} leaked into ${ymd}`);
      }
    }
    days.push(dayRecord);
  }

  return {
    schema_version: '1.0',
    region: 'CN',
    timezone: 'Asia/Shanghai',
    release_id: releaseId,
    generated_at: generatedAt,
    year,
    month,
    holiday_schedule_status: scheduleStatus,
    days,
  };
}

function buildOpenApiSpec(releaseId) {
  return {
    openapi: '3.1.0',
    info: {
      title: 'WenPai WPDate Public Calendar & Almanac Static API',
      version: releaseId,
      description: 'Zero-key read-only static JSON & RFC 5545 iCalendar endpoints for China State Council statutory holidays, makeup workdays, 1901-2100 lunar calendar, 24 solar terms, and modern almanac.',
    },
    servers: ENDPOINTS.map((url) => ({ url })),
    paths: {
      '/meta.json': { get: { summary: 'Release metadata, shard templates, and SHA-256 checksums' } },
      '/cn/latest.json': { get: { summary: 'Rolling multi-year China statutory holidays and weekend makeup workdays' } },
      '/cn/{year}.json': { get: { summary: 'Single-year China statutory holiday and makeup workday dataset' } },
      '/cn/holidays.ics': { get: { summary: 'RFC 5545 iCalendar feed (statutory holidays and makeup workdays)' } },
      '/solar-terms/{year}.json': { get: { summary: '24 solar terms with exact Asia/Shanghai second-level timestamps' } },
      '/almanac/{year}/{month}.json': { get: { summary: 'Monthly full lunar, astronomy, holiday status, and modern almanac shard' } },
    },
  };
}

function main() {
  const args = process.argv.slice(2);
  const getArg = (flag, def = null) => {
    const idx = args.indexOf(flag);
    return idx >= 0 && idx + 1 < args.length ? args[idx + 1] : def;
  };

  const inputDir = path.resolve(getArg('--input-dir', path.join(REPO_ROOT, 'data')));
  const outArg = getArg('--output-dir');
  if (!outArg) {
    console.error('Usage: node scripts/build-public-api-full.mjs --output-dir <dir> [--solar-years 1901-2100] [--almanac-years 2000-2050]');
    process.exit(1);
  }
  const outputDir = path.resolve(outArg);
  const [solarStart, solarEnd] = parseYearRange(getArg('--solar-years', '1901-2100'), 1901, 2100);
  const [almStart, almEnd] = parseYearRange(getArg('--almanac-years', '2024-2030'), 2024, 2030);

  const nowIso = getArg('--generated-at', new Date().toISOString());
  const releaseId = getArg('--release-id', nowIso.slice(0, 10).replace(/-/g, '.') + '-1');
  const dtstamp = new Date().toISOString().replace(/[-:]/g, '').replace(/\.\d+Z$/, 'Z');

  const holidayFiles = fs
    .readdirSync(inputDir)
    .filter((f) => /^holiday-cn-\d{4}\.json$/.test(f))
    .sort();
  if (holidayFiles.length === 0) {
    throw new Error(`No holiday-cn-*.json files found in ${inputDir}`);
  }

  const yearHolidayMap = new Map();
  const filesManifest = {};
  const mergedOverrides = {};
  const mergedDays = [];
  const sourcePapers = {};

  for (const fname of holidayFiles) {
    const expectedYr = Number(fname.match(/(\d{4})/)[1]);
    const raw = JSON.parse(fs.readFileSync(path.join(inputDir, fname), 'utf8'));
    const norm = validateHolidaySnapshot(raw, expectedYr);
    norm.release_id = releaseId;
    norm.generated_at = nowIso;
    yearHolidayMap.set(norm.year, norm);

    const rel = `cn/${norm.year}.json`;
    filesManifest[rel] = writeAndHash(path.join(outputDir, rel), `${JSON.stringify(norm, null, 2)}\n`);
    sourcePapers[String(norm.year)] = norm.papers;
    Object.assign(mergedOverrides, norm.overrides);
    mergedDays.push(...norm.days);
  }

  mergedDays.sort((a, b) => a.date.localeCompare(b.date));
  const holidayYears = [...yearHolidayMap.keys()].sort((a, b) => a - b);

  const latestObj = {
    schema_version: '1.0',
    region: 'CN',
    timezone: 'Asia/Shanghai',
    release_id: releaseId,
    generated_at: nowIso,
    years: holidayYears,
    source_papers: sourcePapers,
    overrides: mergedOverrides,
    days: mergedDays,
  };
  filesManifest['cn/latest.json'] = writeAndHash(
    path.join(outputDir, 'cn/latest.json'),
    `${JSON.stringify(latestObj, null, 2)}\n`
  );
  filesManifest['cn/holidays.ics'] = writeAndHash(
    path.join(outputDir, 'cn/holidays.ics'),
    buildIcs(mergedDays, dtstamp, false)
  );
  filesManifest['cn/holidays-off-only.ics'] = writeAndHash(
    path.join(outputDir, 'cn/holidays-off-only.ics'),
    buildIcs(mergedDays, dtstamp, true)
  );

  let solarCount = 0;
  for (let y = solarStart; y <= solarEnd; y += 1) {
    const stObj = compileSolarTermsYear(y, releaseId, nowIso);
    const rel = `solar-terms/${y}.json`;
    filesManifest[rel] = writeAndHash(path.join(outputDir, rel), `${JSON.stringify(stObj)}\n`);
    solarCount += 1;
  }

  let almanacCount = 0;
  for (let y = almStart; y <= almEnd; y += 1) {
    for (let m = 1; m <= 12; m += 1) {
      const mm = String(m).padStart(2, '0');
      const almObj = compileAlmanacMonth(y, m, yearHolidayMap, releaseId, nowIso);
      const rel = `almanac/${y}/${mm}.json`;
      filesManifest[rel] = writeAndHash(path.join(outputDir, rel), `${JSON.stringify(almObj)}\n`);
      almanacCount += 1;
    }
  }

  const openApiStr = `${JSON.stringify(buildOpenApiSpec(releaseId), null, 2)}\n`;
  filesManifest['openapi.json'] = writeAndHash(path.join(outputDir, 'openapi.json'), openApiStr);

  const metaObj = {
    schema_version: '1.0',
    service: 'wpdate-public-calendar',
    region: 'CN',
    timezone: 'Asia/Shanghai',
    release_id: releaseId,
    generated_at: nowIso,
    primary_gateway: ENDPOINTS[0],
    mirror_gateway: ENDPOINTS[1],
    endpoints: ENDPOINTS,
    years: holidayYears,
    solar_terms_range: [solarStart, solarEnd],
    almanac_range: [almStart, almEnd],
    shard_templates: {
      holiday_year: '/cn/{year}.json',
      solar_terms_year: '/solar-terms/{year}.json',
      almanac_month: '/almanac/{year}/{mm}.json',
    },
    source_papers: sourcePapers,
    files: filesManifest,
  };
  const metaStr = `${JSON.stringify(metaObj, null, 2)}\n`;
  writeAndHash(path.join(outputDir, 'meta.json'), metaStr);
  writeAndHash(path.join(outputDir, 'manifest.json'), metaStr);

  // Post-write SHA-256 verification on disk.
  for (const [rel, spec] of Object.entries(filesManifest)) {
    const diskBuf = fs.readFileSync(path.join(outputDir, rel));
    if (diskBuf.length !== spec.bytes || sha256Hex(diskBuf) !== spec.sha256) {
      throw new Error(`Post-write checksum verification failed for ${rel}`);
    }
  }

  console.log(
    JSON.stringify(
      {
        ok: true,
        output_dir: outputDir,
        release_id: releaseId,
        holiday_years: holidayYears,
        solar_terms_files: solarCount,
        almanac_month_files: almanacCount,
        total_tracked_files: Object.keys(filesManifest).length + 2,
      },
      null,
      2
    )
  );
}

main();
