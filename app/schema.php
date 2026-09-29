<?php
// ============================================================
// Database schema + seed data.
//
// In v1 this was schema.sql — a static file that any web server
// would happily serve to an anonymous visitor (test ST-12/DB-06).
// It is now a PHP file returning a string, so even if it were
// placed inside the document root it would execute rather than
// disclose its contents. It also lives outside the root anyway.
// ============================================================

if (!defined('DPS_NET')) { http_response_code(404); exit; }

// ------------------------------------------------------------
// Timezone convention: every created_at / updated_at / last_seen /
// first_seen column below is stored as UTC (app/functions.php::now_dt()
// writes gmdate('Y-m-d H:i:s'), and SQLite's own datetime('now', ...)
// used in the seed data below defaults to UTC too). Nothing is ever
// stored pre-shifted to Port Moresby time. Rendering to PNG local time
// (UTC+10, no daylight saving) happens in exactly one place --
// app/functions.php::fmt_date() -- so report_audit, escalation_audit,
// partner_action_log and security_events all convert the same way, no
// matter which page reads them.
// ------------------------------------------------------------

return <<<'SQL'
PRAGMA foreign_keys = ON;

-- ---------------------------------------------------------
-- Mock SevisPass directory. Stands in for the real national
-- digital identity integration.
-- ---------------------------------------------------------
CREATE TABLE sevis_directory (
  national_id  TEXT PRIMARY KEY,
  full_name    TEXT NOT NULL,
  role         TEXT NOT NULL CHECK (role IN ('citizen','analyst','partner')),
  org          TEXT NULL,
  active       INTEGER NOT NULL DEFAULT 1
);

INSERT INTO sevis_directory (national_id, full_name, role, org, active) VALUES
('PNG-ID-0001-CTZ', 'Joseph Kaupa',   'citizen', NULL, 1),
('PNG-ID-0002-CTZ', 'Agnes Sine',     'citizen', NULL, 1),
('PNG-ID-0003-CTZ', 'Mary Tovue',     'citizen', NULL, 1),
('PNG-ID-2045-ANL', 'Grace Waigani',  'analyst', 'DICT Cyber Coordination', 1),
('PNG-ID-2046-ANL', 'Ben Toligai',    'analyst', 'DICT Cyber Coordination', 1),
('PNG-ID-2047-ANL', 'Linda Aihi',     'analyst', 'DICT Cyber Coordination', 0),
('PNG-ID-3390-PTN', 'Peter Aisi',     'partner', 'Digicel PNG', 1),
('PNG-ID-3391-PTN', 'Michael Kila',   'partner', 'Vodafone PNG', 1),
('PNG-ID-3392-PTN', 'Ruth Namaliu',   'partner', 'Securities Commission of PNG', 1),
('PNG-ID-3393-PTN', 'Sarah Bogan',    'partner', 'BSP Financial Group', 1),
('PNG-ID-3394-PTN', 'Jonah Wari',     'partner', 'NICTA', 1);

-- ---------------------------------------------------------
-- Citizen reports
-- ---------------------------------------------------------
CREATE TABLE reports (
  id            INTEGER PRIMARY KEY AUTOINCREMENT,
  reference     TEXT UNIQUE,
  citizen_id    TEXT NOT NULL,
  citizen_name  TEXT NOT NULL,
  target        TEXT NOT NULL,          -- canonical form, used for joins
  target_display TEXT NOT NULL,         -- human-readable form
  target_type   TEXT NOT NULL DEFAULT 'other' CHECK (target_type IN ('phone','domain','handle','other')),
  scam_type     TEXT NOT NULL,
  channel       TEXT NOT NULL DEFAULT 'Other',
  description   TEXT NOT NULL,
  amount_lost   REAL NOT NULL DEFAULT 0,
  risk_score    INTEGER NOT NULL DEFAULT 0,
  status        TEXT NOT NULL DEFAULT 'Submitted' CHECK (status IN ('Submitted','Under Review','Escalated','Closed')),
  created_at    TEXT NOT NULL,
  updated_at    TEXT NOT NULL
);
CREATE INDEX idx_reports_target ON reports(target);
CREATE INDEX idx_reports_status ON reports(status);
CREATE INDEX idx_reports_citizen ON reports(citizen_id);

CREATE TABLE report_audit (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  report_id   INTEGER NOT NULL,
  actor       TEXT NOT NULL,
  actor_role  TEXT NOT NULL DEFAULT 'system',
  action      TEXT NOT NULL,
  note        TEXT NULL,
  created_at  TEXT NOT NULL,
  FOREIGN KEY (report_id) REFERENCES reports(id)
);
CREATE INDEX idx_report_audit_report ON report_audit(report_id);

-- ---------------------------------------------------------
-- Aggregate registry of reported targets (numbers/domains/handles)
-- ---------------------------------------------------------
CREATE TABLE targets (
  target         TEXT PRIMARY KEY,
  target_display TEXT NOT NULL,
  target_type    TEXT NOT NULL DEFAULT 'other',
  scam_type      TEXT NOT NULL,
  status         TEXT NOT NULL DEFAULT 'Submitted' CHECK (status IN ('Submitted','Under Review','Escalated','Closed')),
  report_count   INTEGER NOT NULL DEFAULT 0,
  risk_score     INTEGER NOT NULL DEFAULT 0,
  total_loss     REAL NOT NULL DEFAULT 0,
  first_seen     TEXT NOT NULL,
  last_seen      TEXT NOT NULL
);
CREATE INDEX idx_targets_risk ON targets(risk_score DESC);

-- ---------------------------------------------------------
-- Escalations from an analyst to a containment partner
-- ---------------------------------------------------------
CREATE TABLE escalations (
  id            INTEGER PRIMARY KEY AUTOINCREMENT,
  reference     TEXT UNIQUE,
  target        TEXT NOT NULL,
  analyst_id    TEXT NOT NULL,
  analyst_name  TEXT NOT NULL,
  partner_org   TEXT NOT NULL,
  reason        TEXT NOT NULL,
  status        TEXT NOT NULL DEFAULT 'Received' CHECK (status IN ('Received','Under Investigation','Blocked/Suspended','Resolved','Rejected')),
  created_at    TEXT NOT NULL,
  updated_at    TEXT NOT NULL
);
CREATE INDEX idx_escalations_partner ON escalations(partner_org);

CREATE TABLE escalation_audit (
  id             INTEGER PRIMARY KEY AUTOINCREMENT,
  escalation_id  INTEGER NOT NULL,
  actor          TEXT NOT NULL,
  action         TEXT NOT NULL,
  created_at     TEXT NOT NULL,
  FOREIGN KEY (escalation_id) REFERENCES escalations(id)
);

CREATE TABLE partner_action_log (
  id             INTEGER PRIMARY KEY AUTOINCREMENT,
  partner_id     TEXT NOT NULL,
  escalation_id  INTEGER NOT NULL,
  old_status     TEXT NOT NULL,
  new_status     TEXT NOT NULL,
  created_at     TEXT NOT NULL
);

-- ---------------------------------------------------------
-- Referrals to law-enforcement / national response agencies.
-- v1 handled RPNGC only; the agency is now a field, so the same
-- table covers RPNGC Cybercrime Unit, PNGCERT and the NCSC.
-- ---------------------------------------------------------
CREATE TABLE referrals (
  id             INTEGER PRIMARY KEY AUTOINCREMENT,
  target         TEXT NOT NULL,
  agency         TEXT NOT NULL,
  analyst_id     TEXT NOT NULL,
  analyst_name   TEXT NOT NULL,
  reference_note TEXT NULL,
  created_at     TEXT NOT NULL
);
CREATE INDEX idx_referrals_target ON referrals(target);

-- ---------------------------------------------------------
-- Security event log: authentication, authorisation failures,
-- rate limiting, CSRF rejections. Queryable by an analyst.
-- ---------------------------------------------------------
CREATE TABLE security_events (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  event       TEXT NOT NULL,
  severity    TEXT NOT NULL DEFAULT 'info' CHECK (severity IN ('info','warning','critical')),
  actor       TEXT NULL,
  ip_hash     TEXT NULL,
  detail      TEXT NULL,
  created_at  TEXT NOT NULL
);
CREATE INDEX idx_secevents_created ON security_events(created_at DESC);

-- ---------------------------------------------------------
-- Rate limiting buckets
-- ---------------------------------------------------------
CREATE TABLE rate_limits (
  bucket       TEXT PRIMARY KEY,
  hits         INTEGER NOT NULL DEFAULT 0,
  window_start INTEGER NOT NULL
);

-- ---------------------------------------------------------
-- Seed data so the system is demonstrable on first run
-- ---------------------------------------------------------
INSERT INTO reports (reference, citizen_id, citizen_name, target, target_display, target_type, scam_type, channel, description, amount_lost, risk_score, status, created_at, updated_at) VALUES
('RPT-00001','PNG-ID-0001-CTZ','Joseph Kaupa','+67571234567','+675 7123 4567','phone','SMS Phishing','SMS','Received a text claiming to be from my bank asking me to click a link and confirm my account PIN.',0,55,'Under Review',datetime('now','-9 days'),datetime('now','-2 days')),
('RPT-00002','PNG-ID-0002-CTZ','Agnes Sine','+67571234567','+675 7123 4567','phone','SMS Phishing','SMS','Same number texted me too, said my SIM would be blocked unless I verified my details.',0,55,'Under Review',datetime('now','-8 days'),datetime('now','-2 days')),
('RPT-00003','PNG-ID-0002-CTZ','Agnes Sine','quickcash-png.com','quickcash-png.com','domain','Mobile Money Fraud','Website','Website asking for mobile money agent deposits to unlock a prize I never entered.',250,45,'Submitted',datetime('now','-3 days'),datetime('now','-3 days')),
('RPT-00004','PNG-ID-0001-CTZ','Joseph Kaupa','+67578901122','+675 7890 1122','phone','Investment Scam','Social Media','Facebook contact promising 300% returns in two weeks on a coffee export investment scheme.',0,70,'Escalated',datetime('now','-20 days'),datetime('now','-5 days')),
('RPT-00005','PNG-ID-0002-CTZ','Agnes Sine','+67578901122','+675 7890 1122','phone','Investment Scam','Social Media','Same scheme was shared with me by a relative, asked for K500 to activate my account.',500,70,'Escalated',datetime('now','-18 days'),datetime('now','-5 days'));

INSERT INTO report_audit (report_id, actor, actor_role, action, note, created_at) VALUES
(1,'Joseph Kaupa','citizen','Submitted report',NULL,datetime('now','-9 days')),
(1,'Grace Waigani','analyst','Marked Under Review',NULL,datetime('now','-2 days')),
(2,'Agnes Sine','citizen','Submitted report',NULL,datetime('now','-8 days')),
(2,'Grace Waigani','analyst','Marked Under Review',NULL,datetime('now','-2 days')),
(3,'Agnes Sine','citizen','Submitted report',NULL,datetime('now','-3 days')),
(4,'Joseph Kaupa','citizen','Submitted report',NULL,datetime('now','-20 days')),
(4,'Grace Waigani','analyst','Marked Under Review',NULL,datetime('now','-12 days')),
(4,'Grace Waigani','analyst','Escalated to partner','Escalated to Securities Commission of PNG',datetime('now','-5 days')),
(5,'Agnes Sine','citizen','Submitted report',NULL,datetime('now','-18 days')),
(5,'Grace Waigani','analyst','Marked Under Review',NULL,datetime('now','-12 days')),
(5,'Grace Waigani','analyst','Escalated to partner','Escalated to Securities Commission of PNG',datetime('now','-5 days'));

INSERT INTO targets (target, target_display, target_type, scam_type, status, report_count, risk_score, total_loss, first_seen, last_seen) VALUES
('+67571234567','+675 7123 4567','phone','SMS Phishing','Under Review',2,55,0,datetime('now','-9 days'),datetime('now','-2 days')),
('quickcash-png.com','quickcash-png.com','domain','Mobile Money Fraud','Submitted',1,45,250,datetime('now','-3 days'),datetime('now','-3 days')),
('+67578901122','+675 7890 1122','phone','Investment Scam','Escalated',2,70,500,datetime('now','-20 days'),datetime('now','-5 days'));

INSERT INTO escalations (reference, target, analyst_id, analyst_name, partner_org, reason, status, created_at, updated_at) VALUES
('ESC-00001','+67578901122','PNG-ID-2045-ANL','Grace Waigani','Securities Commission of PNG','Two independent reports over 18 days, consistent fake investment scheme pattern requesting upfront activation fees.','Under Investigation',datetime('now','-5 days'),datetime('now','-1 days'));

INSERT INTO escalation_audit (escalation_id, actor, action, created_at) VALUES
(1,'Grace Waigani','Escalated by Grace Waigani',datetime('now','-5 days')),
(1,'Ruth Namaliu','Acknowledged by Ruth Namaliu',datetime('now','-4 days')),
(1,'Ruth Namaliu','Status changed to Under Investigation by Ruth Namaliu',datetime('now','-1 days'));

INSERT INTO partner_action_log (partner_id, escalation_id, old_status, new_status, created_at) VALUES
('PNG-ID-3392-PTN',1,'Received','Under Investigation',datetime('now','-1 days'));
SQL;
