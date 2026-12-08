<div class="wrap page-content p5c23-space">
<a class="f7w-back-button" href="<?= e(url('admin-dashboard')) ?>">← Dashboard Admin</a>
<header class="p5c23-heading"><span class="eyebrow">ADMIN / AKUN</span><h1>Manajemen akun</h1><p>Admin mengelola seluruh akun: membuat akun Staff atau Admin, mengubah peran User, Staff, dan Admin, serta menonaktifkan akun. Akun sendiri tidak bisa diubah di sini, dan sistem selalu menyisakan minimal satu Admin aktif.</p><a class="outline" href="<?= e(url('audit-aktivitas')) ?>">Lihat audit aktivitas</a></header>
<?php if($flash): ?><div class="p5c23-message" role="status"><?= e($flash) ?></div><?php endif; ?>
<section class="p5c23-panel" aria-labelledby="staff-new-title">
<h2 id="staff-new-title">Tambah akun internal</h2><p class="muted">Buat akun Staff atau Admin dengan identitas petugas yang benar. Akun penyewa (User) dibuat sendiri lewat halaman Daftar.</p>
<form method="post" action="<?= e(url('akun-staff-buat')) ?>" class="p5c23-form">
<input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>">
<div class="p5c23-fields"><label>Nama petugas <input name="name" required minlength="2" maxlength="120" autocomplete="off"></label><label>Email petugas <input name="email" type="email" required maxlength="191" autocomplete="off"></label><label>Telepon (opsional) <input name="phone" maxlength="25" autocomplete="off"></label><label>Peran <select name="role"><option value="staff">Staff</option><option value="admin">Admin</option></select></label><label>Kata sandi awal (min. 12 karakter) <input name="password" type="password" required minlength="12" maxlength="72" autocomplete="new-password"></label></div>
<label>Kata sandi Admin saat ini (konfirmasi) <input name="admin_password" type="password" required autocomplete="current-password"></label>
<label class="p5c23-check"><input name="confirm_action" type="checkbox" value="1" required> Saya memverifikasi identitas petugas dan menyetujui pembuatan akun ini.</label>
<button class="primary" type="submit">Buat akun</button>
</form></section>
<section class="p5c23-panel" aria-labelledby="accounts-title">
<h2 id="accounts-title">Akun terdaftar</h2>
<form method="get" action="index.php" class="p5c23-inline"><input type="hidden" name="r" value="akun-kelola"><label for="account-search">Cari nama atau email</label><input id="account-search" type="search" name="q" maxlength="80" value="<?= e($search) ?>"><button class="outline" type="submit">Cari</button><a href="<?= e(url('akun-kelola')) ?>">Reset</a></form>
<?php if(!$rows):?><div class="empty"><h3>Tidak ada akun yang cocok</h3><p>Periksa kata kunci pencarian.</p></div><?php else: ?>
<div class="p5c23-table-scroll" tabindex="0" role="region" aria-label="Daftar akun, gulir horizontal bila diperlukan">
<table class="p5c23-table rtable"><thead><tr><th scope="col">Akun</th><th scope="col">Role</th><th scope="col">Status</th><th scope="col">Tindakan Admin</th></tr></thead><tbody>
<?php foreach($rows as $row): $target=(int)$row['id']; $editable=$target!==(int)$user['id']; $roleLabel=['user'=>'User','staff'=>'Staff','admin'=>'Admin'][$row['role']]??$row['role']; ?>
<tr><th scope="row"><strong><?= e($row['name']) ?></strong><small><?= e($row['email']) ?></small></th><td data-label="Role"><?= e($roleLabel) ?></td><td data-label="Status"><?= (int)$row['is_active']===1?'Aktif':'Nonaktif' ?></td><td data-label="Tindakan">
<?php if(!$editable): ?><span class="muted">Akun kamu sendiri</span><?php else: ?>
<details class="p5c23-action"><summary>Kelola akun</summary><div class="p5c23-action-body">
<form method="post" action="<?= e(url('akun-ubah-role')) ?>"><input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>"><input type="hidden" name="id" value="<?= $target ?>"><label>Role baru <select name="role"><option value="user" <?= $row['role']==='user'?'selected':'' ?>>User</option><option value="staff" <?= $row['role']==='staff'?'selected':'' ?>>Staff</option><option value="admin" <?= $row['role']==='admin'?'selected':'' ?>>Admin</option></select></label><label>Kata sandi Admin <input type="password" name="admin_password" required autocomplete="current-password"></label><label class="p5c23-check"><input name="confirm_action" type="checkbox" value="1" required> Konfirmasi perubahan role</label><button class="outline" type="submit">Simpan role</button></form>
<form method="post" action="<?= e(url('akun-ubah-status')) ?>"><input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>"><input type="hidden" name="id" value="<?= $target ?>"><input type="hidden" name="enabled" value="<?= (int)$row['is_active']===1?'0':'1' ?>"><p><?= (int)$row['is_active']===1?'Menonaktifkan akun akan memblokir login berikutnya dan akses pada request selanjutnya.':'Mengaktifkan kembali akun akan mengizinkan login sesuai role.' ?></p><label>Kata sandi Admin <input type="password" name="admin_password" required autocomplete="current-password"></label><label class="p5c23-check"><input name="confirm_action" type="checkbox" value="1" required> Konfirmasi perubahan status akun</label><button type="submit" class="outline"><?= (int)$row['is_active']===1?'Nonaktifkan akun':'Aktifkan akun' ?></button></form>
</div></details>
<?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?>
<p class="muted">Daftar dibatasi 100 akun per pencarian. Tidak ada kata sandi atau hash yang ditampilkan.</p></section>
</div>
