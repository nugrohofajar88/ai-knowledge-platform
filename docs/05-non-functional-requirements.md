# Non-Functional Requirements

## Performance

- Pencarian harus terasa responsif untuk penggunaan harian.
- Sistem harus menangani permintaan AI tanpa mengganggu pengalaman inti.

## Security

- Data pengguna harus dipisahkan per workspace.
- Akses harus tervalidasi pada setiap request penting.
- Aktivitas sensitif harus tercatat.

## Reliability

- Sistem harus tetap dapat digunakan meskipun fitur AI sedang lambat.
- Operasi inti seperti membaca dan mencari knowledge item harus tetap stabil.

## Scalability

- Arsitektur harus dapat tumbuh dari penggunaan kecil ke multi-tenant SaaS.
- Komponen AI dan retrieval harus dipisahkan agar mudah dikembangkan.

## Maintainability

- Struktur sistem harus jelas dan modular.
- API, data model, dan UI harus mudah diperluas.

