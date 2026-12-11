# UML Comprehensive — CV Maker

Dokumen ini adalah paket UML/diagram arsitektur yang komprehensif untuk working tree CV Maker. Semua diagram disusun dari routes, migration, service/controller, dan audit repository yang tersedia. Ini **bukan** bukti deployment live, penetrasi test, atau PostgreSQL/Supavisor aktif.

**Pembacaan:** panah utama mengarah ke kanan (kiri → kanan). Diagram deployment memisahkan trust boundary browser, aplikasi, storage, dan penyedia eksternal.

## 1. Use Case Diagram

```mermaid
flowchart LR
    Guest([Pengunjung])
    User([Pengguna Terautentikasi])
    Admin([Administrator Pembayaran])
    Ollama([Ollama Lokal])
    Jooble([Jooble])
    SMTP([SMTP])

    subgraph Public["Kasus Publik dan Akun"]
        UC01[Melihat beranda dan metadata]
        UC02[Registrasi akun]
        UC03[Masuk dan keluar]
        UC04[Meminta reset kata sandi]
        UC05[Memperbarui kata sandi]
    end

    subgraph CV["Kasus Pembuatan CV"]
        UC10[Membuat atau menggandakan CV]
        UC11[Mengedit delapan langkah CV]
        UC12[Unggah dan tampilkan foto]
        UC13[Memilih tema dan format kertas]
        UC14[Pratinjau CV]
        UC15[Hitung jumlah halaman]
        UC16[Unduh PDF]
        UC17[Hapus CV secara soft]
    end

    subgraph AI["Kasus AI Opsional"]
        UC20[Memberi cerita karier]
        UC21[Memberi persetujuan AI]
        UC22[Menerima draft teredaksi]
        UC23[Memeriksa dan menyempurnakan draft]
        UC24[Menandai draft untuk disimpan]
    end

    subgraph Jobs["Kasus Pencarian dan Lamaran"]
        UC30[Memberi atau mencabut persetujuan pekerjaan]
        UC31[Mengelola preferensi pencarian]
        UC32[Memperbarui lowongan]
        UC33[Menyimpan atau menyembunyikan hasil]
        UC34[Melihat kecocokan dan gap skill]
        UC35[Melacak status lamaran]
        UC36[Mencabut persetujuan dan menghapus match CV]
    end

    subgraph Payment["Kasus Pembayaran Manual"]
        UC40[Melihat QR dan checkout]
        UC41[Mengunggah bukti pembayaran]
        UC42[Meninjau antrean pembayaran]
        UC43[Menambah atau mengganti QR]
        UC44[Menolak atau menyetujui pembayaran]
    end

    Guest --> UC01
    Guest --> UC02
    Guest --> UC03
    Guest --> UC04

    User --> UC05
    User --> UC10
    User --> UC11
    User --> UC12
    User --> UC13
    User --> UC14
    User --> UC15
    User --> UC16
    User --> UC17
    User --> UC20
    User --> UC21
    User --> UC22
    User --> UC23
    User --> UC24
    User --> UC30
    User --> UC31
    User --> UC32
    User --> UC33
    User --> UC34
    User --> UC35
    User --> UC36
    User --> UC40
    User --> UC41

    Admin --> UC42
    Admin --> UC43
    Admin --> UC44

    UC21 --> Ollama
    UC22 --> Ollama
    UC23 --> Ollama
    UC32 --> Jooble
    UC04 --> SMTP
    UC41 --> UC44
    UC14 -.-> UC16
    UC16 -.-> UC44
    UC30 -.-> UC31
    UC31 -.-> UC32
    UC32 -.-> UC33
    UC33 -.-> UC35
```

## 2. Component/Package Diagram

```mermaid
flowchart LR
    subgraph Browser["Browser"]
        UI["View PHP / HTML lokal"]
        Alpine["Alpine.js"]
        HTMX["HTMX"]
        SW["Service Worker"]
    end

    subgraph CI4["CodeIgniter 4 Application"]
        Routes["Routes"]
        Filters["Session, CSRF, Credential Filter"]
        Controllers["Controllers"]
        Services["Domain Services"]
        Repositories["Repositories"]
        Models["Models / Entities"]
        Libraries["Libraries / Adapters"]
    end

    subgraph Domain["Domain Areas"]
        CV["CV Builder and Render"]
        AI["AI Drafting"]
        Jobs["Job Search and Tracking"]
        Payments["Manual Payments"]
        Auth["Authentication"]
    end

    subgraph Storage["Application Storage"]
        DB["Database"]
        Files["Writable Filesystem"]
        Session["Session Files"]
    end

    subgraph External["Optional External Boundaries"]
        Ollama["Ollama Runtime"]
        Jooble["Jooble API"]
        SMTP["SMTP Service"]
    end

    Browser --> Routes
    Routes --> Filters
    Filters --> Controllers
    Controllers --> Services
    Controllers --> Libraries
    Services --> Repositories
    Services --> Models
    Repositories --> DB
    Models --> DB
    Libraries --> Files
    Libraries --> Ollama
    Libraries --> Jooble
    Libraries --> SMTP

    Controllers --> CV
    Controllers --> AI
    Controllers --> Jobs
    Controllers --> Payments
    Controllers --> Auth

    CV --> Models
    AI --> Services
    Jobs --> Repositories
    Payments --> Services
    Auth --> DB

    UI --> Alpine
    UI --> HTMX
    SW -.static asset only.-> UI
```

## 3. Key Class Diagram

```mermaid
classDiagram
    direction LR

    class CvBuilderController {
        +edit(cvId, step)
        +autosave(cvId, step)
        +uploadPhoto(cvId)
        +photo(cvId)
        +delete(cvId)
    }

    class CvBuilderService {
        +load(userId, cvId)
        +findOwned(userId, cvId)
        +saveStep(userId, cvId, step, payload)
        +updatePhotoPath(userId, cvId, path)
    }

    class CvRenderService {
        +renderHtml(userId, cvId, themeKey)
        +buildDocument(userId, cvId)
        +renderDocumentHtml(document)
    }

    class CvAiDraftService {
        +isEnabled()
        +sanitizeStory(story, identity)
        +generate(input)
        +refine(input)
    }

    class CvAiDraftGeneratorInterface {
        <<interface>>
        +status()
        +generate(input)
    }

    class OllamaCvAiDraftGenerator
    class CvAiSanitizer

    class JobPreferenceService {
        +workflow(userId, cvId)
        +grantConsent(userId, cvId)
        +revokeConsent(userId, cvId)
        +savePreferences(userId, cvId, input)
    }

    class JobIngestService {
        +refresh(userId, cvId)
    }

    class JobProviderInterface {
        <<interface>>
        +search(query)
    }

    class JoobleProvider
    class JobNormalizer
    class MatchScorer
    class JobSearchRepository

    class CvPaymentService {
        +submitProof(userId, cvId, proof)
        +findForOwner(userId, cvId)
        +review(paymentId, reviewerId, status, note)
        +isAdmin(email)
    }

    class PaymentImageStorage {
        <<interface>>
        +store(image, kind)
        +read(path)
        +delete(path)
    }

    class CvEntity {
        +id
        +user_id
        +title
        +theme_key
        +paper_size
        +deleted_at
    }

    CvBuilderController --> CvBuilderService
    CvBuilderController --> CvRenderService
    CvBuilderService --> CvEntity
    CvRenderService --> CvBuilderService
    CvAiDraftService --> CvAiDraftGeneratorInterface
    CvAiDraftService --> CvAiSanitizer
    CvAiDraftGeneratorInterface <|.. OllamaCvAiDraftGenerator
    JobPreferenceService --> JobSearchRepository
    JobIngestService --> JobProviderInterface
    JobIngestService --> JobNormalizer
    JobIngestService --> MatchScorer
    JobIngestService --> JobSearchRepository
    JobProviderInterface <|.. JoobleProvider
    CvPaymentService --> PaymentImageStorage
    CvPaymentService --> CvEntity
```

## 4. Sequence — Membuat dan Mengedit CV

```mermaid
sequenceDiagram
    autonumber
    actor User as Pengguna
    participant Route as Route/Filter
    participant Controller as CvBuilder
    participant Service as CvBuilderService
    participant Model as CV Models
    participant DB as Database

    User->>Route: GET /dashboard/cv/{cvId}/step/{n}
    Route->>Route: Session + credential filter
    Route->>Controller: edit(cvId, step)
    Controller->>Service: load(currentUser.id, cvId)
    Service->>Model: findOwned(userId, cvId)
    Model->>DB: SELECT owner-scoped CV
    DB-->>Model: CV entity or empty
    Model-->>Service: owned CV
    Service-->>Controller: CV, profile, dan child rows
    Controller-->>User: Builder HTML

    User->>Route: POST /dashboard/cv/{cvId}/autosave/{step}
    Route->>Route: CSRF + session validation
    Route->>Controller: autosave(payload)
    Controller->>Controller: validate JSON and throttle
    Controller->>Service: saveStep(userId, cvId, step, payload)
    Service->>DB: validate, update, and save collections
    Service-->>Controller: saved or validation exception

    alt step 1 sampai 6
        Controller->>Controller: MatchService.recomputeForCv
        Controller-->>User: 503 jika recompute gagal setelah save
    else step lainnya
        Controller-->>User: status saved
    end
```

## 5. Sequence — AI Draft dengan Consent

```mermaid
sequenceDiagram
    autonumber
    actor User as Pengguna
    participant Dashboard as Dashboard Controller
    participant AI as CvAiDraftService
    participant Sanitizer as CvAiSanitizer
    participant Ollama as Ollama (optional)
    participant DB as Database

    User->>Dashboard: Kirim profil dan cerita
    Dashboard->>AI: sanitizeStory(story, identity)
    AI->>Sanitizer: redaksi PII pola
    Sanitizer-->>AI: teks best-effort
    AI-->>Dashboard: version cerita teredaksi
    Dashboard-->>User: halaman consent + review
    User->>Dashboard: SETUJUI dan generate
    Dashboard->>AI: generate(sanitized input)
    AI->>AI: throttle per-user + host validation
    AI->>Ollama: POST via redirect-disabled transport
    Ollama-->>AI: draft hasil
    AI->>Sanitizer: validasi/redaksi output
    Sanitizer-->>AI: draft tervalidasi
    AI-->>Dashboard: draft
    Dashboard-->>User: review dan refine

    alt user explicitly saves
        User->>Dashboard: POST ai/save
        Dashboard->>DB: buat/isi CV setelah review
        DB-->>Dashboard: saved
        Dashboard-->>User: redirect ke builder
    else draft dibatalkan
        User->>Dashboard: keluar/tidak save
        Dashboard-->>User: draft tidak dipersist ke CV
    end

    Note over AI,Ollama: Retensi log/telemetri Ollama tidak dibuktikan.<br/>Redaksi adalah best-effort, bukan jaminan PII-free.
```

## 6. Sequence — Job Search dan Consent Revocation

```mermaid
sequenceDiagram
    autonumber
    actor User as Pengguna
    participant Jobs as Jobs Controller
    participant Preference as JobPreferenceService
    participant Refresh as JobIngestService
    participant Provider as Jooble Provider
    participant Repo as JobSearchRepository
    participant DB as Database

    User->>Jobs: buka pencarian lowongan
    Jobs->>Preference: workflow(userId, cvId)
    Preference->>DB: load owner CV + consent

    alt consent belum ada
        Jobs-->>User: halaman consent
        User->>Jobs: POST consent
        Jobs->>Preference: grantConsent
        Preference->>DB: set consent
    else consent aktif
        User->>Jobs: simpan preferensi
        Jobs->>Preference: savePreferences
        Preference->>DB: validate and persist
    end

    User->>Jobs: POST refresh
    Jobs->>Refresh: refresh(userId, cvId)
    Refresh->>Preference: enforce consent and limits
    Refresh->>Provider: outbound minimized query
    Provider-->>Refresh: provider results
    Refresh->>Refresh: normalize and score
    Refresh->>Repo: persist cache/postings/matches
    Repo->>DB: transaction
    DB-->>Repo: committed
    Refresh-->>Jobs: refresh result
    Jobs-->>User: daftar hasil

    User->>Jobs: revoke consent
    Jobs->>Preference: revokeConsent
    Preference->>DB: lock CV preference/track state
    Preference->>Repo: remove CV matches
    Repo->>DB: commit deletion
    Jobs-->>User: consent revoked

    Note over Refresh,Provider: Permintaan outbound yang sudah dimulai tidak dapat ditarik kembali.
```

## 7. Sequence — Manual Payment

```mermaid
sequenceDiagram
    autonumber
    actor Payer as Pemilik CV
    actor Admin as Administrator
    participant Checkout as CvPayments
    participant Service as CvPaymentService
    participant Files as PaymentImageStorage
    participant DB as Database

    Payer->>Checkout: GET checkout(cvId)
    Checkout->>Service: findForOwner(userId, cvId)
    Service->>DB: owner-scoped payment lookup
    DB-->>Service: payment/price
    Service-->>Checkout: payment state
    Checkout-->>Payer: QR dan form bukti

    Payer->>Checkout: POST proof(image)
    Checkout->>Checkout: throttle + validate file
    Checkout->>Service: submitProof(userId, cvId, proof)
    Service->>DB: ensure owner and create/update payment
    Service->>Files: store proof privately
    Files-->>Service: proof path
    Service->>DB: persist proof metadata
    DB-->>Payer: pending

    Admin->>Checkout: GET admin queue
    Checkout->>Service: isAdmin(email)
    Checkout->>Service: pendingPayments
    Service->>DB: list pending payments
    Checkout-->>Admin: antrean dan bukti

    Admin->>Checkout: POST approve/reject + note
    Checkout->>Service: review(paymentId, reviewerId, status, note)
    Service->>DB: transition payment status
    DB-->>Service: result
    Service-->>Checkout: success/failure
    Checkout-->>Admin: status updated

    Payer->>Checkout: GET download(cvId)
    Checkout->>Service: hasPaid(userId, cvId)
    Service->>DB: approved payment lookup
    alt approved
        Checkout-->>Payer: render PDF
    else not approved
        Checkout-->>Payer: payment required
    end

    Note over Payer,Admin: Pembayaran manual bukan bukti gateway bahwa dana diterima.
```

## 8. State Machine — CV Lifecycle

```mermaid
stateDiagram-v2
    direction LR
    [*] --> Draft: create or quick-create
    Draft --> Editing: open builder
    Editing --> Validating: autosave
    Validating --> Editing: valid save
    Validating --> ValidationError: invalid data
    ValidationError --> Editing: user repairs
    Editing --> Previewing: preview/theme/pages
    Previewing --> Editing: back to builder
    Previewing --> PaymentRequired: request download
    PaymentRequired --> PaymentPending: submit proof
    PaymentPending --> DownloadApproved: admin approves
    PaymentPending --> PaymentRequired: admin rejects
    DownloadApproved --> Previewing: download PDF
    Editing --> SoftDeleted: delete
    Previewing --> SoftDeleted: delete
    SoftDeleted --> [*]

    note right of SoftDeleted
        Soft delete tidak membuktikan
        hard delete, penghapusan child,
        foto, tracker, atau backup.
    end note
```

## 9. State Machine — Payment

```mermaid
stateDiagram-v2
    direction LR
    [*] --> NoPayment: checkout opened
    NoPayment --> Pending: proof submitted
    Pending --> Approved: admin approves
    Pending --> Rejected: admin rejects
    Rejected --> Pending: replacement proof
    Approved --> [*]: download entitlement
```

## 10. State Machine — Job Match dan Application

```mermaid
stateDiagram-v2
    direction LR
    [*] --> New: match ingested
    New --> Saved: user saves
    New --> Hidden: user hides
    Saved --> Hidden: user hides
    Hidden --> New: restore
    Saved --> TrackerCreated: begin application
    TrackerCreated --> NotApplied
    NotApplied --> Applied
    Applied --> Interviewing
    Interviewing --> Offer
    Interviewing --> Rejected
    Applied --> Withdrawn
    Interviewing --> Withdrawn
    Offer --> Rejected
    Offer --> Withdrawn
```

## 11. Activity — Consent and Data Minimization

```mermaid
flowchart LR
    Start([Start refresh]) --> Owner["Verify owner-scoped CV"]
    Owner --> Consent{"Consent active?"}
    Consent -- No --> Stop1["Stop and show consent"]
    Stop1 --> End1([End])
    Consent -- Yes --> Limit{"Per-CV / per-user limit available?"}
    Limit -- No --> Stop2["Return limit response"]
    Stop2 --> End2([End])
    Limit -- Yes --> Build["Build minimized query"]
    Build --> Strip["Exclude name, email, phone"]
    Strip --> Send["Send role, skills, location"]
    Send --> Provider["Jooble"]
    Provider --> Response{"Provider response valid?"}
    Response -- No --> Log["Log operational error"]
    Log --> End3([End])
    Response -- Yes --> Normalize["Normalize and dedupe"]
    Normalize --> Match["Compute match score"]
    Match --> Revoked{"Consent revoked during refresh?"}
    Revoked -- Yes --> Rollback["Do not persist matches"]
    Rollback --> End4([End])
    Revoked -- No --> Persist["Persist cache, posting, and match"]
    Persist --> End5([End])
```

## 12. Deployment Diagram

```mermaid
flowchart LR
    subgraph Client["Browser Trust Boundary"]
        Browser["Desktop / Mobile Browser"]
        CSP["CSP / CSRF / Cookies"]
    end

    subgraph Host["Application Host — deployment not verified"]
        CI4["CodeIgniter 4 / PHP 8.2+"]
        Assets["Compiled CSS / JS"]
        PDF["Dompdf"]
        Session["File Sessions"]
        Uploads["writable/uploads<br/>photos and proof"]
    end

    subgraph DBBoundary["Primary Database — configured default"]
        PG["PostgreSQL / Supavisor path"]
        RLS["RLS enabled; no policies defined"]
    end

    subgraph LocalAI["Optional Local Runtime"]
        Ollama["Ollama endpoint"]
    end

    subgraph Providers["Optional External Providers"]
        Jooble["Jooble API"]
        SMTP["SMTP"]
    end

    Browser -->|"HTTPS [operator verifies]"| CSP
    CSP --> CI4
    CI4 --> Assets
    CI4 --> PDF
    CI4 --> Session
    CI4 --> Uploads
    CI4 --> PG
    CI4 -.consented AI.-> Ollama
    CI4 -.consented search.-> Jooble
    CI4 -.reset/payment notification.-> SMTP

    PG -.no row policies.-> RLS
```

## 13. Logical ERD

Mermaid ERD ringkas ini mencakup semua 30 tabel aplikasi dan authentication. Tabel penuh dipetakan dalam empat diagram SVG pada [ERD.md](./ERD.md).

```mermaid
erDiagram
    USERS ||--o{ IDENTITIES : has
    USERS ||--o{ REMEMBER_TOKENS : owns
    USERS ||--o{ USER_GROUPS : assigned
    USERS ||--o{ USER_PERMISSIONS : assigned
    USERS ||--o{ CVS : owns
    USERS o|--o{ CV_DOWNLOAD_PAYMENTS : pays
    USERS o|--o{ CV_DOWNLOAD_PAYMENTS : reviews
    USERS o|--o{ LOGIN_ATTEMPTS : attempted
    USERS o|--o{ TOKEN_LOGIN_ATTEMPTS : attempted

    CVS ||--o| CV_PROFILES : has
    CVS ||--o{ CV_LINKS : has
    CVS ||--o{ CV_EXPERIENCES : has
    CVS ||--o{ CV_EDUCATIONS : has
    CVS ||--o{ CV_SKILL_GROUPS : has
    CVS ||--o{ CV_PROJECTS : has
    CVS ||--o{ CV_CERTIFICATIONS : has
    CVS ||--o{ CV_ORGANIZATIONS : has
    CVS ||--o{ CV_AWARDS : has
    CVS ||--o{ CV_LANGUAGES : has
    CVS ||--o{ CV_CUSTOM_SECTIONS : has
    CVS ||--o{ CV_SECTION_SETTINGS : configures
    CVS ||--o| JOB_PREFERENCES : has
    CVS ||--o{ JOB_REFRESH_LOG : refreshes
    CVS ||--o{ JOB_MATCHES : matches
    CVS o|--o| CV_DOWNLOAD_PAYMENTS : unlocks
    CVS o|--o{ JOB_APPLICATION_TRACKERS : tracks

    JOB_POSTINGS ||--o{ JOB_MATCHES : matched
    JOB_MATCHES o|--o| JOB_APPLICATION_TRACKERS : optional
    JOB_APPLICATION_TRACKERS ||--o{ JOB_APPLICATION_EVENTS : records

    USERS {
        uuid id PK
        varchar username UK
        varchar status
        datetime created_at
    }
    IDENTITIES {
        uuid id PK
        uuid user_id FK
        varchar type
        varchar secret
    }
    LOGIN_ATTEMPTS {
        uuid id PK
        uuid user_id
        varchar ip_address
        datetime date
    }
    TOKEN_LOGIN_ATTEMPTS {
        uuid id PK
        uuid user_id
        varchar ip_address
        datetime date
    }
    REMEMBER_TOKENS {
        uuid id PK
        uuid user_id FK
        varchar selector UK
        varchar hashed_validator
    }
    USER_GROUPS {
        uuid id PK
        uuid user_id FK
        varchar group
    }
    USER_PERMISSIONS {
        uuid id PK
        uuid user_id FK
        varchar permission
    }
    CVS {
        uuid id PK
        uuid user_id FK
        varchar title
        varchar theme_key
        varchar paper_size
        datetime deleted_at
    }
    CV_PROFILES {
        uuid id PK
        uuid cv_id PK, FK
        varchar full_name
        varchar email
        varchar phone
        text summary
        varchar photo_path
    }
    CV_LINKS {
        uuid id PK
        uuid cv_id FK
        varchar label
        varchar url
    }
    CV_EXPERIENCES {
        uuid id PK
        uuid cv_id FK
        varchar company
        varchar position
        date start_date
    }
    CV_EDUCATIONS {
        uuid id PK
        uuid cv_id FK
        varchar institution
        varchar degree
        date start_date
    }
    CV_SKILL_GROUPS {
        uuid id PK
        uuid cv_id FK
        varchar name
        text items
    }
    CV_PROJECTS {
        uuid id PK
        uuid cv_id FK
        varchar name
        text bullets
    }
    CV_CERTIFICATIONS {
        uuid id PK
        uuid cv_id FK
        varchar name
        varchar issuer
        date issued_at
    }
    CV_ORGANIZATIONS {
        uuid id PK
        uuid cv_id FK
        varchar organization
        varchar role
    }
    CV_AWARDS {
        uuid id PK
        uuid cv_id FK
        varchar title
        text description
    }
    CV_LANGUAGES {
        uuid id PK
        uuid cv_id FK
        varchar name
        varchar level
    }
    CV_CUSTOM_SECTIONS {
        uuid id PK
        uuid cv_id FK
        varchar title
        text items
    }
    CV_SECTION_SETTINGS {
        uuid id PK
        uuid cv_id FK
        varchar section_key
        boolean is_visible
        integer sort_order
    }
    JOB_PREFERENCES {
        uuid id PK
        uuid cv_id PK, FK
        text title
        text location
        datetime consent_at
    }
    SKILL_DICTIONARY {
        uuid id PK
        varchar canonical
        varchar family
    }
    TITLE_DICTIONARY {
        uuid id PK
        varchar canonical
        varchar normalized_title
    }
    JOB_QUERY_CACHE {
        uuid id PK
        varchar query_hash UK
        json posting_ids
        datetime expires_at
    }
    JOB_POSTINGS {
        uuid id PK
        varchar dedupe_hash UK
        varchar title
        varchar location
        varchar link
        datetime expires_at
    }
    JOB_REFRESH_LOG {
        uuid id PK
        uuid cv_id FK
        varchar status
        text error
        datetime requested_at
    }
    JOB_MATCHES {
        uuid id PK
        uuid cv_id FK
        uuid job_posting_id FK
        integer match_score
        varchar status
    }
    JOB_APPLICATION_TRACKERS {
        uuid id PK
        uuid cv_id FK
        uuid match_id UK, FK
        varchar status
        text notes
    }
    JOB_APPLICATION_EVENTS {
        uuid id PK
        uuid tracker_id FK
        varchar status
        text note
        datetime created_at
    }
    CV_DOWNLOAD_PAYMENTS {
        uuid id PK
        uuid cv_id UK, FK
        uuid user_id FK
        uuid reviewed_by FK
        varchar status
        integer amount_idr
        varchar proof_path
    }
```

## 14. Deployment/Trust Boundary Security View

```mermaid
flowchart LR
    subgraph Internet["Untrusted Internet"]
        Attacker["Unauthenticated Client"]
    end

    subgraph AppBoundary["Application Authorization Boundary"]
        Session["Shield Session"]
        CSRF["CSRF Filter"]
        Owner["Owner-Scoped Service Queries"]
        Admin["Admin Email Guard"]
        Rate["Per-route / per-user Throttles"]
    end

    subgraph DataBoundary["Sensitive Data Boundary"]
        DB["PostgreSQL"]
        CVFiles["CV Photo Files"]
        ProofFiles["Payment Proof Files"]
    end

    subgraph ProviderBoundary["Provider Boundary"]
        Jooble["Jooble"]
        Ollama["Ollama"]
        SMTP["SMTP"]
    end

    Attacker -->|"login, reset, unsafe requests"| Session
    Session --> CSRF
    CSRF --> Owner
    CSRF --> Admin
    Owner --> Rate
    Admin --> Rate
    Rate --> DB
    Rate --> CVFiles
    Rate --> ProofFiles
    Owner -.consent.-> Jooble
    Owner -.consent.-> Ollama
    Session -.reset.-> SMTP

    Attacker -.must not reach.-> CVFiles
    Attacker -.must not reach.-> ProofFiles
    Attacker -.RLS is not owner isolation.-> DB

    Note["Application authorization remains the primary control"]
```

## 15. Catatan Evidence dan Batas Klaim

| Diagram | Bukti sumber | Status validasi |
|---|---|---|
| Use case dan routes | `app/Config/Routes.php` dan route matrix | Repository route inventory |
| Component/class | Controllers, services, libraries, models | Working-tree source review |
| Sequence CV | `CvBuilder`, `CvBuilderService`, tests | Regression local untuk perilaku teruji |
| Sequence AI | `Dashboard`, AI service, Ollama adapter | Perilaku local; runtime deployment tidak diverifikasi |
| Sequence jobs | `Jobs`, preference/ingest services, repository | Consented query/flow lokal; Jooble live tidak diverifikasi |
| Sequence payment | `CvPayments`, `CvPaymentService`, storage | Manual review only; tidak membuktikan settlement |
| State CV/payment/jobs | Migration, service, test status | Model logical, bukan live concurrency evidence |
| Deployment | Audit threat model dan config | Intended/configured path; deployment live belum diverifikasi |
| ERD | Migration-derived audit snapshot | Not live database introspection |

**Caveat penting:**

- Relasi payment `user_id` dan `cv_id` tidak memiliki composite FK yang mengunci kepemilikan; invariant harus tetap dijaga oleh service.
- RLS aktif pada beberapa tabel tetapi tidak ada row policy; application owner-scoping adalah kontrol utama.
- CV soft delete tidak membuktikan penghapusan fisik child rows, file, atau backup.
- Job cache memuat posting IDs dalam JSON dan tidak direlasikan oleh foreign key.
- Authentication attempt tables menyimpan `user_id` tanpa FK agar records tetap tersedia.
- Semua diagram adalah representasi repository-grounded, bukan klaim production-ready.
