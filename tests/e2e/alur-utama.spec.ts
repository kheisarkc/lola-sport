import { expect, Page, test } from '@playwright/test';
import { resolve } from 'node:path';

/*
 * Alur utama tiga aktor lewat browser sungguhan (HP dan desktop):
 * pelanggan pesan dan kirim bukti -> pegawai verifikasi, terima pelunasan, tandai hadir
 * -> pemilik melihat omzet yang sama dengan rinciannya.
 */

const password = 'DemoLola2026!';

/** Tanggal operasional N hari dari sekarang (WIB), format YYYY-MM-DD. */
function daysFromNow(days: number): string {
  return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta' }).format(new Date(Date.now() + days * 86_400_000));
}

async function login(page: Page, email: string) {
  await page.goto('/masuk');
  await page.getByLabel('Email').fill(email);
  await page.getByLabel('Kata sandi').fill(password);
  await page.getByRole('button', { name: 'Masuk' }).click();
}

async function expectNoHorizontalScroll(page: Page) {
  expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
}

test('pelanggan, pegawai, dan pemilik menyelesaikan satu reservasi', async ({ page, browser }, testInfo) => {
  // Tiap proyek (hp/desktop) memakai tanggal berbeda supaya slotnya tidak bentrok.
  const date = daysFromNow(testInfo.project.name === 'hp' ? 5 : 6);
  const phone = '081234567890';

  // --- Pelanggan (tanpa akun) ---
  await page.goto(`/?tanggal=${date}`);
  await expectNoHorizontalScroll(page);
  // Langkah 1: pilih dua jam berurutan, lalu Lanjut.
  await page.getByRole('button', { name: 'Pilih Futsal Sintetis jam 19.00' }).click();
  await page.getByRole('button', { name: 'Pilih Futsal Sintetis jam 20.00' }).click();
  await expect(page.locator('#select-bar')).toContainText('2 jam · 19.00 - 21.00');
  await expect(page.locator('#select-bar')).toContainText('Rp260.000');
  await page.getByRole('link', { name: 'Lanjut' }).click();

  // Langkah 2: data pemesan + pilih DP.
  await expect(page.getByText('19.00 - 21.00 WIB')).toBeVisible();
  await page.getByLabel('Nama pemesan').fill('Pelanggan E2E');
  await page.getByLabel('Nomor WhatsApp').fill(phone);
  await expect(page.getByRole('radio', { name: /Bayar DP/ })).toBeChecked();
  await page.getByRole('button', { name: 'Pesan dan bayar' }).click();

  // Langkah 3: kirim bukti DP.
  await expect(page.getByText('Menunggu pembayaran')).toBeVisible();
  const code = (await page.locator('.code-box').innerText()).trim();
  expect(code).toMatch(/^LS-[A-Z0-9]{6}$/);

  // Pilihan DP dari langkah 2 dibawa ke sini, tidak ditanyakan lagi.
  await expect(page.locator('.pay-fixed')).toContainText('Bayar DP');
  await expect(page.locator('.pay-fixed')).toContainText('Rp130.000');
  await expect(page.getByRole('radio')).toHaveCount(0);
  await expect(page.getByText(/tunai/)).toHaveCount(0);
  await expect(page.getByRole('button', { name: 'Batalkan pesanan' })).toBeVisible();

  // Kembali ke jadwal lalu melanjutkan pesanan yang sama.
  await page.goto('/');
  await expect(page.locator('.my-bookings')).toContainText(code);
  await page.locator('.my-bookings').getByRole('link', { name: 'Lanjut bayar' }).click();
  await expect(page.locator('.code-box')).toHaveText(code);
  await page.getByLabel(/Bukti pembayaran/).setInputFiles({
    name: 'bukti.pdf', mimeType: 'application/pdf', buffer: Buffer.from('%PDF-1.4 bukti demo'),
  });
  await page.getByRole('button', { name: 'Kirim bukti' }).click();
  await expect(page.getByText('Bukti terkirim. Pegawai akan memeriksanya.')).toBeVisible();
  await expect(page.getByText('Menunggu verifikasi').first()).toBeVisible();

  // Jadwal publik menampilkan slot terisi tanpa nama pemesan.
  await page.goto(`/?tanggal=${date}`);
  await expect(page.getByRole('button', { name: 'Pilih Futsal Sintetis jam 19.00' })).toHaveCount(0);
  await expect(page.getByText('Pelanggan E2E')).toHaveCount(0);

  // --- Pegawai ---
  const staffContext = await browser.newContext({ ...testInfo.project.use });
  const staff = await staffContext.newPage();
  await login(staff, 'pegawai@lola.test');
  await expect(staff).toHaveURL(/\/pegawai\/verifikasi$/);
  // Menu bawah menunjukkan ada bukti yang menunggu.
  await expect(staff.locator('.bottom-nav')).toContainText('Cek bukti');
  await expect(staff.locator('.nav-count')).toBeVisible();

  await expect(staff.locator('.proof-item').filter({ hasText: code })).toBeVisible();
  // Kartu pesanan di jadwal mengarah ke bukti yang sesuai.
  await staff.goto(`/pegawai?tanggal=${date}`);
  const card = staff.locator('.booking-card').filter({ hasText: code });
  await expect(staff.locator('.list-section.group-cek')).toContainText(code);
  await card.getByRole('link', { name: 'Cek bukti Rp130.000' }).click();
  await expectNoHorizontalScroll(staff);
  const proof = staff.locator('.proof-item').filter({ hasText: code });
  const accept = proof.getByRole('button', { name: 'Uang sudah masuk' });
  await expect(proof).toContainText('DP QRIS');
  await expect(proof.getByRole('link', { name: code })).toHaveCount(0);
  staff.once('dialog', (dialog) => dialog.dismiss());
  await accept.click();
  await expect(accept).toBeEnabled();
  staff.once('dialog', (dialog) => dialog.accept());
  await accept.click();
  const receipt = staff.locator('.s-receipt');
  await expect(receipt).toContainText(code);
  await expect(receipt).toContainText('Sisa pembayaran Rp130.000');
  await receipt.getByRole('link', { name: 'Lihat pesanan di jadwal' }).click();
  await expect(staff.locator('#tanggal-kalender')).toHaveValue(date);
  await expect(card.getByRole('button', { name: 'Pelanggan datang' })).toHaveCount(0);
  await expect(card).toContainText('DP Rp130.000 dari Rp260.000');
  await card.getByText('Catat pelunasan di tempat').click();
  const cash = card.getByRole('button', { name: 'Tunai', exact: true });
  staff.once('dialog', (dialog) => dialog.dismiss());
  await cash.click();
  await expect(cash).toBeEnabled();
  staff.once('dialog', (dialog) => dialog.accept());
  await cash.click();
  await expect(staff.getByText(code + ' lunas. Pelunasan tunai Rp130.000 dicatat.')).toBeVisible();
  await expect(card.locator('.badge-money')).toHaveText('Lunas');
  await expectNoHorizontalScroll(staff);

  // Detail pesanan bisa dibuka dari kartu.
  await card.getByRole('link', { name: new RegExp(code) }).click();
  await expect(staff.locator('.booking-card-code')).toHaveText(code);
  await expectNoHorizontalScroll(staff);
  await staffContext.close();

  // --- Pelanggan cek ulang dengan kode + nomor WA dari browser lain ---
  const otherContext = await browser.newContext({ ...testInfo.project.use });
  const other = await otherContext.newPage();
  await other.goto(`/reservasi/${code}`);
  await expect(other).toHaveURL(/\/cek$/);
  await other.getByLabel('Kode booking').fill(code);
  await other.getByLabel('Nomor WhatsApp').fill(phone);
  await other.getByRole('button', { name: 'Lihat reservasi' }).click();
  await expect(other.getByText('Terkonfirmasi')).toBeVisible();
  await expect(other.getByText(/Jadwal kamu aman dan sudah lunas/)).toBeVisible();
  await expect(other.locator('#pay-form')).toHaveCount(0);
  await expect(other.locator('.c-pay-list')).toContainText('DP Rp130.000');
  await expect(other.locator('.c-pay-list')).toContainText('Pelunasan Rp130.000');
  await expectNoHorizontalScroll(other);
  await otherContext.close();

  // --- Pemilik ---
  const ownerContext = await browser.newContext({ ...testInfo.project.use });
  const owner = await ownerContext.newPage();
  await login(owner, 'pemilik@lola.test');
  await expect(owner).toHaveURL(/\/pemilik$/);
  // Ringkasan: angka utama + pembagian tunai/QRIS, tanpa tombol yang mengubah pesanan.
  await expect(owner.locator('.kpi').first()).toContainText('Uang masuk');
  await expect(owner.locator('.split-list').first()).toContainText('Tunai');
  await expect(owner.locator('.split-list').first()).toContainText('QRIS');
  await expect(owner.getByRole('button', { name: /Terima|Uang sudah masuk/ })).toHaveCount(0);
  await expectNoHorizontalScroll(owner);
  // Transaksi: DP lewat QRIS + pelunasan tunai, keduanya bisa ditelusuri ke kode.
  await owner.locator('.bottom-nav').getByRole('link', { name: 'Transaksi' }).click();
  const tx = owner.locator('.tx-card').filter({ hasText: code });
  await expect(tx).toHaveCount(2);
  await expect(tx.filter({ hasText: 'Pelunasan' })).toContainText('Tunai');
  await expect(tx.filter({ hasText: 'DP' })).toContainText('QRIS');
  await expectNoHorizontalScroll(owner);
  await ownerContext.close();
});

test('halaman pegawai dan pemilik tertutup tanpa login', async ({ page }) => {
  await page.goto('/pegawai');
  await expect(page).toHaveURL(/\/masuk$/);
  await page.goto('/pemilik');
  await expect(page).toHaveURL(/\/masuk$/);
});

test('filter olahraga dan jam bertahan saat penyewa berganti tanggal', async ({ page }) => {
  await page.goto('/?tanggal=' + daysFromNow(1));
  await page.locator('.c-pill').filter({ hasText: 'Badminton' }).click();
  const court = page.locator('.c-court:visible').first();
  await court.getByRole('button', { name: 'Malam', exact: true }).click();
  await page.locator('a.c-day').nth(2).click();
  await expect(page.locator('.c-pill.active')).toHaveText('Badminton');
  await expect(court.locator('.c-period-tab.active')).toHaveText('Malam');
  await expect(page.locator('#select-bar')).toBeHidden();
});

test('tanggal pilihan dan identitas penyewa tetap sesuai saat pindah lapangan', async ({ page }) => {
  await login(page, 'pegawai@lola.test');
  await page.locator('.bottom-nav').getByRole('link', { name: 'Jadwal', exact: true }).click();
  await page.locator('.date-chips a').nth(1).click();
  const date = await page.locator('#tanggal-kalender').inputValue();
  await page.locator('.bottom-nav').getByRole('link', { name: 'Pesan baru' }).click();
  await expect(page.locator('#walk-in input[name=date]')).toHaveValue(date);
  await page.locator('#customer_name').fill('Penyewa Demo');
  await page.locator('#customer_phone').fill('081234567890');
  await page.locator('.staff-slot[data-hour="11"]').click();
  await page.locator('.court-tabs a').nth(1).click();
  await expect(page.locator('#customer_name')).toHaveValue('Penyewa Demo');
  await expect(page.locator('#customer_phone')).toHaveValue('081234567890');
  await expect(page.locator('#hour')).toHaveValue('');
  await expect(page.locator('#order-review')).toBeHidden();
});

test('pemilik masuk setelah halaman lama pegawai dibuka tanpa sesi', async ({ page }) => {
  // Setelah keluar, Kembali dan muat ulang menyimpan tujuan pegawai sebelum login baru.
  await page.goto('/pegawai/lainnya');
  await expect(page).toHaveURL(/\/masuk$/);
  await page.getByLabel('Email').fill('pemilik@lola.test');
  await page.getByLabel('Kata sandi').fill(password);
  await page.getByRole('button', { name: 'Masuk' }).click();
  await expect(page).toHaveURL(/\/pemilik$/);
  await expect(page.locator('.bottom-nav')).toContainText('Ringkasan');
  await expectNoHorizontalScroll(page);
});
