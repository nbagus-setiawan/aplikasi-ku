/**
 * Format angka menjadi string mata uang Rupiah (contoh: Rp 10.000, Rp -5.000).
 */
export function formatRupiah(value: number): string {
  const rounded = Math.round(Number.isFinite(value) ? value : 0);
  const abs = Math.abs(rounded);
  const formatted = abs.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  return rounded < 0 ? `Rp -${formatted}` : `Rp ${formatted}`;
}

/**
 * Format input angka mentah menjadi pemisah ribuan titik (contoh: 10000 -> 10.000).
 */
export function formatRibuanInput(raw: string): string {
  const digits = raw.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
  if (!digits) return '';
  return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

/**
 * Mengembalikan tanggal hari ini dalam format dd-mm-yyyy.
 */
export function todayIndo(): string {
  const d = new Date();
  const dd = String(d.getDate()).padStart(2, '0');
  const mm = String(d.getMonth() + 1).padStart(2, '0');
  return `${dd}-${mm}-${d.getFullYear()}`;
}

/**
 * Mengonversi string tanggal dd-mm-yyyy atau yyyy-mm-dd ke format database yyyy-mm-dd.
 */
export function toDbDate(val: string): string | null {
  const t = val.trim();
  const indo = t.match(/^(\d{2})-(\d{2})-(\d{4})$/);
  if (indo) return `${indo[3]}-${indo[2]}-${indo[1]}`;
  if (/^\d{4}-\d{2}-\d{2}$/.test(t)) return t;
  return null;
}
