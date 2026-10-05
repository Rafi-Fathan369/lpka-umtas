# ERD — Sistem Informasi LPKA UMTAS

**Versi:** 1.0  
**Status:** Initial Database Design  
**Project:** Sistem Informasi LPKA UMTAS  
**Framework:** Laravel 13  
**Database:** MySQL 8+  

Dokumen ini menjadi rancangan awal struktur data untuk Sistem Informasi LPKA UMTAS. Struktur dibuat agar mendukung website publik, role dan permission, layanan mahasiswa, workflow pengajuan, revisi dokumen, kuesioner, portal eksternal, unduhan publik, arsip laporan internal, dan pengembangan AI di fase berikutnya.

---

# 1. Prinsip Desain Database

Database harus mengikuti prinsip berikut:

- generic submission architecture;
- service type berbasis database;
- workflow berbasis database;
- role-based access control;
- division-aware authorization;
- private file storage;
- document versioning;
- immutable workflow history;
- internal report archives;
- scalable reporting;
- AI-ready tanpa ketergantungan AI.

Jangan membuat tabel terpisah untuk Proposal, PKM, P2MW, Surat Peminjaman, dan layanan lain jika seluruhnya dapat ditangani melalui domain `submissions`.

---

# 2. Gambaran ERD Utama

```mermaid
erDiagram

    DIVISIONS {
        bigint id PK
        string code UK
        string name
        string slug UK
        text description
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    USERS {
        bigint id PK
        bigint division_id FK
        string name
        string email UK
        string password
        string nim
        string phone
        boolean is_active
        timestamp email_verified_at
        string remember_token
        timestamp created_at
        timestamp updated_at
    }

    ROLES {
        bigint id PK
        string name UK
        string guard_name
    }

    PERMISSIONS {
        bigint id PK
        string name UK
        string guard_name
    }

    MODEL_HAS_ROLES {
        bigint role_id FK
        bigint model_id
        string model_type
    }

    ROLE_HAS_PERMISSIONS {
        bigint permission_id FK
        bigint role_id FK
    }

    SERVICE_TYPES {
        bigint id PK
        bigint division_id FK
        string code UK
        string name
        string slug UK
        text description
        boolean allow_guest
        boolean is_confidential
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    SERVICE_REQUIREMENTS {
        bigint id PK
        bigint service_type_id FK
        string name
        string document_code
        text description
        boolean is_required
        string allowed_extensions
        integer max_size_mb
        integer sort_order
        timestamp created_at
        timestamp updated_at
    }

    SERVICE_WORKFLOW_STEPS {
        bigint id PK
        bigint service_type_id FK
        integer step_order
        string role_key
        string name
        text description
        boolean is_required
        timestamp created_at
        timestamp updated_at
    }

    SUBMISSIONS {
        bigint id PK
        bigint user_id FK
        bigint service_type_id FK
        bigint division_id FK
        bigint current_workflow_step_id FK
        string tracking_code UK
        string document_number
        string guest_name
        string guest_nim
        string guest_study_program
        string guest_faculty
        string guest_email
        string guest_phone
        string title
        text description
        string status
        timestamp submitted_at
        timestamp completed_at
        timestamp created_at
        timestamp updated_at
    }

    SUBMISSION_FILES {
        bigint id PK
        bigint submission_id FK
        bigint uploaded_by FK
        bigint service_requirement_id FK
        string document_category
        string original_name
        string stored_name
        string file_path
        string mime_type
        bigint file_size
        integer version
        boolean is_current
        timestamp created_at
        timestamp updated_at
    }

    SUBMISSION_HISTORIES {
        bigint id PK
        bigint submission_id FK
        bigint user_id FK
        string action
        string from_status
        string to_status
        text notes
        timestamp created_at
    }

    SUBMISSION_COMMENTS {
        bigint id PK
        bigint submission_id FK
        bigint user_id FK
        string visibility
        text body
        timestamp created_at
        timestamp updated_at
    }

    SUBMISSION_APPROVALS {
        bigint id PK
        bigint submission_id FK
        bigint workflow_step_id FK
        bigint approver_id FK
        string decision
        text notes
        timestamp decided_at
        timestamp created_at
        timestamp updated_at
    }

    POST_CATEGORIES {
        bigint id PK
        string name
        string slug UK
        timestamp created_at
        timestamp updated_at
    }

    POSTS {
        bigint id PK
        bigint category_id FK
        bigint author_id FK
        string title
        string slug UK
        text excerpt
        longtext content
        string thumbnail
        string status
        timestamp published_at
        timestamp created_at
        timestamp updated_at
    }

    QUICK_LINKS {
        bigint id PK
        string name
        string url
        string icon
        text description
        integer sort_order
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    DOWNLOADS {
        bigint id PK
        bigint uploaded_by FK
        string title
        text description
        string category
        string original_name
        string stored_name
        string file_path
        string mime_type
        bigint file_size
        boolean is_active
        timestamp published_at
        timestamp created_at
        timestamp updated_at
    }

    QUESTIONNAIRES {
        bigint id PK
        bigint created_by FK
        string title
        string slug UK
        text description
        string access_type
        timestamp starts_at
        timestamp ends_at
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    QUESTIONS {
        bigint id PK
        bigint questionnaire_id FK
        text question_text
        string question_type
        boolean is_required
        integer sort_order
        timestamp created_at
        timestamp updated_at
    }

    QUESTION_OPTIONS {
        bigint id PK
        bigint question_id FK
        string option_text
        integer sort_order
        timestamp created_at
        timestamp updated_at
    }

    QUESTIONNAIRE_RESPONSES {
        bigint id PK
        bigint questionnaire_id FK
        bigint user_id FK
        string respondent_name
        string respondent_email
        timestamp submitted_at
        timestamp created_at
        timestamp updated_at
    }

    ANSWERS {
        bigint id PK
        bigint response_id FK
        bigint question_id FK
        bigint option_id FK
        text answer_text
        timestamp created_at
        timestamp updated_at
    }

    REPORT_TYPES {
        bigint id PK
        string code UK
        string name
        text description
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    REPORT_ARCHIVES {
        bigint id PK
        bigint report_type_id FK
        bigint division_id FK
        bigint uploaded_by FK
        string title
        integer year
        string period
        string document_number
        date document_date
        text description
        string original_name
        string stored_name
        string file_path
        string mime_type
        bigint file_size
        timestamp created_at
        timestamp updated_at
    }

    DIVISIONS ||--o{ USERS : "has"
    ROLES ||--o{ MODEL_HAS_ROLES : "assigned"
    USERS ||--o{ MODEL_HAS_ROLES : "receives"
    ROLES ||--o{ ROLE_HAS_PERMISSIONS : "has"
    PERMISSIONS ||--o{ ROLE_HAS_PERMISSIONS : "assigned"

    DIVISIONS ||--o{ SERVICE_TYPES : "handles"
    SERVICE_TYPES ||--o{ SERVICE_REQUIREMENTS : "requires"
    SERVICE_TYPES ||--o{ SERVICE_WORKFLOW_STEPS : "defines"
    SERVICE_TYPES ||--o{ SUBMISSIONS : "classifies"

    DIVISIONS ||--o{ SUBMISSIONS : "receives"
    USERS ||--o{ SUBMISSIONS : "creates"
    SERVICE_WORKFLOW_STEPS ||--o{ SUBMISSIONS : "current step"

    SUBMISSIONS ||--o{ SUBMISSION_FILES : "contains"
    SERVICE_REQUIREMENTS ||--o{ SUBMISSION_FILES : "maps"
    USERS ||--o{ SUBMISSION_FILES : "uploads"

    SUBMISSIONS ||--o{ SUBMISSION_HISTORIES : "logs"
    USERS ||--o{ SUBMISSION_HISTORIES : "acts"

    SUBMISSIONS ||--o{ SUBMISSION_COMMENTS : "has"
    USERS ||--o{ SUBMISSION_COMMENTS : "writes"

    SUBMISSIONS ||--o{ SUBMISSION_APPROVALS : "receives"
    SERVICE_WORKFLOW_STEPS ||--o{ SUBMISSION_APPROVALS : "defines"
    USERS ||--o{ SUBMISSION_APPROVALS : "approves"

    POST_CATEGORIES ||--o{ POSTS : "contains"
    USERS ||--o{ POSTS : "authors"

    USERS ||--o{ DOWNLOADS : "uploads"

    USERS ||--o{ QUESTIONNAIRES : "creates"
    QUESTIONNAIRES ||--o{ QUESTIONS : "contains"
    QUESTIONS ||--o{ QUESTION_OPTIONS : "has"
    QUESTIONNAIRES ||--o{ QUESTIONNAIRE_RESPONSES : "receives"
    USERS ||--o{ QUESTIONNAIRE_RESPONSES : "submits"
    QUESTIONNAIRE_RESPONSES ||--o{ ANSWERS : "contains"
    QUESTIONS ||--o{ ANSWERS : "answered"
    QUESTION_OPTIONS ||--o{ ANSWERS : "selected"

    REPORT_TYPES ||--o{ REPORT_ARCHIVES : "categorizes"
    DIVISIONS ||--o{ REPORT_ARCHIVES : "owns"
    USERS ||--o{ REPORT_ARCHIVES : "uploads"
```

---

# 3. Entitas Identity dan Authorization

## 3.1 `users`

Menyimpan seluruh user terautentikasi.

Role tidak disimpan sebagai kolom string di tabel ini.

Fields:

| Field | Type | Notes |
|---|---|---|
| id | bigint | PK |
| division_id | bigint nullable | FK ke divisions |
| name | varchar | Nama user |
| email | varchar unique | Login |
| password | varchar | Hash |
| nim | varchar nullable | Untuk mahasiswa |
| phone | varchar nullable | Nomor kontak |
| is_active | boolean | Status akun |
| email_verified_at | timestamp nullable | Verifikasi email |
| remember_token | varchar nullable | Laravel |
| created_at | timestamp | |
| updated_at | timestamp | |

`division_id` terutama dipakai untuk `kepala_bagian`.

Untuk user lain, nilainya boleh NULL.

---

## 3.2 `roles`, `permissions`, dan tabel pivot

Dikelola oleh Spatie Laravel Permission.

Role awal:

- `mahasiswa`
- `super_admin`
- `kepala_bagian`
- `kepala_lpka`

Penting:

Tidak ada role terpisah untuk tiga Kepala Bagian.

Perbedaan ditentukan oleh `division_id`.

---

# 4. Entitas Organisasi

## 4.1 `divisions`

Seed awal:

| code | name |
|---|---|
| PMB | Penalaran, Minat dan Bakat |
| KWI | Kewirausahaan dan Inkubator Bisnis |
| KAL | Konseling dan Alumni |

Fields:

- id
- code
- name
- slug
- description
- is_active
- timestamps

Relasi:

- Division hasMany Users
- Division hasMany ServiceTypes
- Division hasMany Submissions
- Division hasMany ReportArchives

---

# 5. Entitas Master Layanan

## 5.1 `service_types`

Menyimpan jenis layanan.

Contoh:

| Code | Name | Division |
|---|---|---|
| PROP | Proposal Kegiatan | PMB |
| PINJAM | Surat Peminjaman | PMB |
| PKM | Program Kreativitas Mahasiswa | PMB |
| P2MW | Program Pembinaan Mahasiswa Wirausaha | KWI |
| INKUB | Inkubator Bisnis | KWI |
| KONSEL | Konseling | KAL |
| ALUMNI | Layanan Alumni | KAL |

Fields:

- id
- division_id
- code
- name
- slug
- description
- allow_guest
- is_confidential
- is_active
- timestamps

---

## 5.2 `service_requirements`

Menyimpan requirement dokumen per layanan.

Contoh Proposal Kegiatan:

- Proposal — required
- RAB — required
- Surat Pengantar — required
- Lampiran — optional

Fields:

- id
- service_type_id
- name
- document_code
- description
- is_required
- allowed_extensions
- max_size_mb
- sort_order
- timestamps

---

## 5.3 `service_workflow_steps`

Menyimpan workflow layanan.

Contoh Proposal:

| step_order | role_key | name |
|---:|---|---|
| 1 | super_admin | Verifikasi Administrasi |
| 2 | kepala_bagian | Review Kepala Bagian |
| 3 | kepala_lpka | Persetujuan Kepala LPKA |

Contoh Surat Peminjaman:

| step_order | role_key |
|---:|---|
| 1 | super_admin |
| 2 | kepala_bagian |

Fields:

- id
- service_type_id
- step_order
- role_key
- name
- description
- is_required
- timestamps

Constraint:

`service_type_id + step_order` harus unique.

---

# 6. Entitas Pengajuan

## 6.1 `submissions`

Tabel transaksi utama.

Semua proposal, surat, PKM, P2MW, dan layanan lain menggunakan tabel ini.

Fields:

- id
- user_id nullable
- service_type_id
- division_id
- current_workflow_step_id nullable
- tracking_code
- document_number nullable
- guest_name nullable
- guest_nim nullable
- guest_study_program nullable
- guest_faculty nullable
- guest_email nullable
- guest_phone nullable
- title
- description nullable
- status
- submitted_at nullable
- completed_at nullable
- timestamps

Recommended indexes:

- tracking_code unique
- document_number unique nullable
- service_type_id
- division_id
- user_id
- status
- submitted_at

---

## 6.2 Status Submission

Recommended values:

- `DRAFT`
- `SUBMITTED`
- `IN_REVIEW`
- `REVISION_REQUIRED`
- `REVISED`
- `APPROVED`
- `REJECTED`
- `COMPLETED`

Current actor/stage tidak ditentukan hanya dari status.

Gunakan `current_workflow_step_id`.

---

## 6.3 `submission_files`

Menyimpan file submission beserta versi.

Fields:

- id
- submission_id
- uploaded_by nullable
- service_requirement_id nullable
- document_category
- original_name
- stored_name
- file_path
- mime_type
- file_size
- version
- is_current
- timestamps

Contoh:

Proposal v1:
- version = 1
- is_current = false

Proposal v2:
- version = 2
- is_current = true

File lama tidak dihapus.

---

## 6.4 `submission_histories`

Menyimpan timeline proses.

Fields:

- id
- submission_id
- user_id nullable
- action
- from_status nullable
- to_status nullable
- notes nullable
- created_at

Contoh action:

- CREATED
- SUBMITTED
- ADMIN_VERIFIED
- REVISION_REQUESTED
- REVISION_UPLOADED
- APPROVED
- REJECTED
- COMPLETED

History tidak boleh editable secara normal.

---

## 6.5 `submission_comments`

Menyimpan catatan.

Fields:

- id
- submission_id
- user_id
- visibility
- body
- timestamps

Visibility:

- `APPLICANT`
- `INTERNAL`

`INTERNAL` tidak boleh tampil ke mahasiswa atau guest tracking.

---

## 6.6 `submission_approvals`

Menyimpan keputusan setiap workflow step.

Fields:

- id
- submission_id
- workflow_step_id
- approver_id
- decision
- notes
- decided_at
- timestamps

Decision:

- `approved`
- `revision_requested`
- `rejected`

Approval record tidak boleh hanya bergantung pada status submission.

---

# 7. Workflow Contoh

## 7.1 Proposal Kegiatan

```text
Mahasiswa
   ↓
Super Admin
   ↓
Kepala Bagian
   ↓
Kepala LPKA
   ↓
Completed
```

## 7.2 Surat Peminjaman

```text
Mahasiswa
   ↓
Super Admin
   ↓
Kepala Bagian
   ↓
Completed
```

## 7.3 Konseling

```text
Mahasiswa
   ↓
Bagian Konseling
   ↓
Tindak lanjut
```

Tidak semua workflow harus menuju Kepala LPKA.

---

# 8. Entitas Berita

## 8.1 `post_categories`

Fields:

- id
- name
- slug
- timestamps

Contoh kategori:

- Kemahasiswaan
- Prestasi
- PKM
- P2MW
- Kewirausahaan
- Alumni
- Ormawa

## 8.2 `posts`

Fields:

- id
- category_id
- author_id
- title
- slug
- excerpt
- content
- thumbnail
- status
- published_at
- timestamps

Status contoh:

- DRAFT
- PUBLISHED

---

# 9. Entitas Portal

## 9.1 `quick_links`

Menyimpan link eksternal.

Fields:

- id
- name
- url
- icon nullable
- description nullable
- sort_order
- is_active
- timestamps

Contoh:

- SIAKAD
- Tracer Study
- E-Learning
- Repository
- Website UMTAS

---

# 10. Entitas Unduhan Publik

## 10.1 `downloads`

Hanya untuk file publik.

Fields:

- id
- uploaded_by
- title
- description
- category
- original_name
- stored_name
- file_path
- mime_type
- file_size
- is_active
- published_at
- timestamps

Contoh:

- Template Proposal
- Template RAB
- Pedoman PKM
- Formulir

Jangan gunakan tabel ini untuk arsip laporan internal.

---

# 11. Entitas Kuesioner

## 11.1 `questionnaires`

Fields:

- id
- created_by
- title
- slug
- description
- access_type
- starts_at
- ends_at
- is_active
- timestamps

Access type:

- `PUBLIC`
- `AUTHENTICATED`

## 11.2 `questions`

Fields:

- id
- questionnaire_id
- question_text
- question_type
- is_required
- sort_order
- timestamps

Question types:

- text
- textarea
- radio
- checkbox
- select
- rating

## 11.3 `question_options`

Fields:

- id
- question_id
- option_text
- sort_order
- timestamps

## 11.4 `questionnaire_responses`

Fields:

- id
- questionnaire_id
- user_id nullable
- respondent_name nullable
- respondent_email nullable
- submitted_at
- timestamps

## 11.5 `answers`

Fields:

- id
- response_id
- question_id
- option_id nullable
- answer_text nullable
- timestamps

---

# 12. Entitas Arsip Laporan Internal

## 12.1 `report_types`

Seed awal dapat berisi:

- Laporan Tahunan
- Laporan Semester
- Laporan Triwulan
- Laporan Kegiatan
- Laporan Evaluasi
- Laporan Kuesioner
- Laporan Tracer Study
- Laporan Lainnya

Fields:

- id
- code
- name
- description
- is_active
- timestamps

---

## 12.2 `report_archives`

Arsip internal LPKA.

Fields:

- id
- report_type_id
- division_id nullable
- uploaded_by
- title
- year
- period nullable
- document_number nullable
- document_date nullable
- description nullable
- original_name
- stored_name
- file_path
- mime_type
- file_size
- timestamps

Jika `division_id` NULL, laporan dapat dianggap sebagai laporan tingkat LPKA secara keseluruhan.

Recommended indexes:

- year
- division_id
- report_type_id
- document_number

---

# 13. Hak Akses Arsip Laporan

## Mahasiswa
Tidak memiliki akses.

## Kepala Bagian
Hanya arsip dengan:

`report_archives.division_id == user.division_id`

## Kepala LPKA
Dapat melihat seluruh arsip.

## Super Admin
Dapat melihat dan mengelola seluruh arsip.

File arsip menggunakan private storage.

---

# 14. Notifications

Gunakan Laravel database notifications.

Notifikasi dapat digunakan untuk:

- submission diterima;
- revisi diminta;
- revisi dikirim;
- submission diteruskan;
- submission disetujui;
- submission ditolak;
- submission selesai.

---

# 15. Activity Log

Gunakan activity/audit log.

Informasi minimal:

- actor/user;
- event/action;
- subject type;
- subject ID;
- old value jika relevan;
- new value jika relevan;
- IP jika relevan;
- user agent jika relevan;
- timestamp.

Audit log tidak boleh editable oleh user biasa.

---

# 16. Recommended Model Relationships

## User

- belongsTo Division
- hasMany Submissions
- hasMany SubmissionFiles
- hasMany SubmissionHistories
- hasMany SubmissionComments
- hasMany SubmissionApprovals
- hasMany Posts
- hasMany Downloads
- hasMany Questionnaires
- hasMany QuestionnaireResponses
- hasMany ReportArchives
- HasRoles

## Division

- hasMany Users
- hasMany ServiceTypes
- hasMany Submissions
- hasMany ReportArchives

## ServiceType

- belongsTo Division
- hasMany ServiceRequirements
- hasMany ServiceWorkflowSteps
- hasMany Submissions

## ServiceRequirement

- belongsTo ServiceType
- hasMany SubmissionFiles

## ServiceWorkflowStep

- belongsTo ServiceType
- hasMany SubmissionApprovals
- hasMany current Submissions

## Submission

- belongsTo User nullable
- belongsTo ServiceType
- belongsTo Division
- belongsTo current WorkflowStep nullable
- hasMany SubmissionFiles
- hasMany SubmissionHistories
- hasMany SubmissionComments
- hasMany SubmissionApprovals

## ReportArchive

- belongsTo ReportType
- belongsTo Division nullable
- belongsTo uploader User

---

# 17. Recommended Migration Order

Urutan awal yang disarankan:

1. create divisions table
2. add division_id to users
3. create Spatie permission tables
4. create service_types
5. create service_requirements
6. create service_workflow_steps
7. create submissions
8. create submission_files
9. create submission_histories
10. create submission_comments
11. create submission_approvals
12. create post_categories
13. create posts
14. create quick_links
15. create downloads
16. create questionnaires
17. create questions
18. create question_options
19. create questionnaire_responses
20. create answers
21. create report_types
22. create report_archives
23. notifications
24. activity logs

Urutan dapat disesuaikan jika dependency foreign key memerlukan perubahan.

---

# 18. Soft Delete Recommendation

Pertimbangkan soft deletes untuk:

- service_types;
- posts;
- downloads;
- report_archives.

Jangan soft-delete atau hard-delete history dan approval tanpa alasan bisnis yang jelas.

---

# 19. Foreign Key Delete Rules

Gunakan aturan konservatif.

Contoh:

- jangan cascade-delete submissions jika division dihapus;
- nonaktifkan division daripada menghapus jika sudah dipakai;
- jangan cascade-delete approvals/history ketika user dinonaktifkan;
- service type yang sudah punya submission sebaiknya dinonaktifkan.

---

# 20. Index Recommendations

Minimal indexes:

## users
- email unique
- nim
- division_id

## divisions
- code unique
- slug unique

## service_types
- code unique
- slug unique
- division_id
- is_active

## service_workflow_steps
- service_type_id
- step_order
- unique(service_type_id, step_order)

## submissions
- tracking_code unique
- document_number unique nullable
- user_id
- division_id
- service_type_id
- current_workflow_step_id
- status
- submitted_at

## submission_files
- submission_id
- service_requirement_id
- uploaded_by
- is_current

## report_archives
- year
- division_id
- report_type_id
- document_number

---

# 21. Security Notes

Authorization harus mempertimbangkan:

- role;
- permission;
- ownership;
- division;
- confidentiality;
- workflow state.

Contoh larangan:

- mahasiswa tidak boleh melihat submission mahasiswa lain;
- Kepala Bagian tidak boleh melihat division lain;
- public user tidak boleh melihat report archives;
- INTERNAL comments tidak boleh tampil ke applicant;
- confidential counseling tidak boleh tampil ke role yang tidak berhak.

File download wajib melalui authorization.

---

# 22. Future AI Compatibility

Tidak perlu membuat tabel AI pada MVP.

Namun struktur data harus tetap rapi agar nanti AI dapat membaca:

- service types;
- FAQ;
- submissions;
- histories;
- comments;
- report archives;
- questionnaires;
- reporting data.

Jangan menambahkan vector database, embedding, atau tabel AI sebelum fase AI dimulai.

---

# 23. Ringkasan Domain

```text
IDENTITY
├── users
├── roles
├── permissions
└── divisions

SERVICE MASTER
├── service_types
├── service_requirements
└── service_workflow_steps

SUBMISSION
├── submissions
├── submission_files
├── submission_histories
├── submission_comments
└── submission_approvals

PUBLIC CONTENT
├── post_categories
├── posts
├── quick_links
└── downloads

QUESTIONNAIRE
├── questionnaires
├── questions
├── question_options
├── questionnaire_responses
└── answers

INTERNAL ARCHIVE
├── report_types
└── report_archives

SYSTEM
├── notifications
└── activity_logs
```

---

# 24. Kesimpulan

ERD ini menjadi desain data awal untuk Sistem Informasi LPKA UMTAS.

Keputusan inti:

- seluruh Kepala Bagian menggunakan satu role `kepala_bagian`;
- perbedaan Kepala Bagian menggunakan `division_id`;
- semua jenis layanan memakai generic `submissions`;
- requirement dan workflow disimpan di database;
- workflow tidak harus sama antar layanan;
- file submission mendukung versioning;
- file internal menggunakan private storage;
- approval disimpan sebagai record terpisah;
- timeline/history tetap tersimpan;
- internal comment tidak boleh terekspos ke mahasiswa;
- konseling dapat bersifat confidential;
- laporan tahunan/arsip lembaga bersifat internal;
- arsip laporan terpisah dari unduhan publik;
- struktur database siap dikembangkan ke AI tanpa membangun AI pada MVP.
