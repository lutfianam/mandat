'use strict';
const fs = require('fs');
const path = require('path');
const data = JSON.parse(fs.readFileSync(process.argv[2], 'utf8'));
const kode = fs.readFileSync(path.join(__dirname, '..', 'public', 'assets', 'js', 'verifikasi.js'), 'utf8');

function El(tag) { this.tag = tag; this.children = []; this.attrs = {}; this.className = ''; this._teks = ''; this.hidden = false; this.value = ''; this.ln = {}; this.tBodies = null; }
El.prototype.appendChild = function (c) { this.children.push(c); return c; };
El.prototype.setAttribute = function (k, v) { this.attrs[k] = v; };
El.prototype.getAttribute = function (k) { return this.attrs[k] === undefined ? null : this.attrs[k]; };
El.prototype.addEventListener = function (t, f) { (this.ln[t] = this.ln[t] || []).push(f); };
El.prototype.requestSubmit = function () { (this.ln.submit || []).forEach((f) => f({ preventDefault() {} })); };
El.prototype.scrollIntoView = function () {};
El.prototype.focus = function () {};
Object.defineProperty(El.prototype, 'textContent', { get() { return this._teks; }, set(v) { this._teks = String(v); this.children = []; } });

const ids = {};
['form-vf', 'vf-hasil', 'vf-status', 'vf-ket', 'vf-kartu', 'vf-tabel', 'vf-galat', 'vr', 'vh', 'vu-langkah', 'vu-teks', 'vu-terapkan', 'vu-kembali'].forEach((i) => { ids[i] = new El('x'); });
ids['vf-tabel'].tBodies = [new El('tbody')];
const document = { getElementById: (i) => ids[i] || null, createElement: (t) => new El(t) };
const window = { crypto: globalThis.crypto, location: { search: '?resi=' + encodeURIComponent(data.resi) } };
const fetchTiruan = () => Promise.resolve({ ok: true, json: () => Promise.resolve(data) });
function Option(teks, nilai) { return Object.assign(new El('option'), { _teks: teks, value: String(nilai) }); }

new Function('window', 'document', 'fetch', 'Option', kode)(window, document, fetchTiruan, Option);

setTimeout(() => {
  const baris = ids['vf-tabel'].tBodies[0].children.map((tr) => tr.children.map((td) => td._teks));
  process.stdout.write(JSON.stringify({ status: ids['vf-status']._teks, kelas: ids['vf-status'].className, ket: ids['vf-ket']._teks, baris }));
}, 300);
