# Database Design

## Design Goals

- Mendukung multi-tenant workspace
- Mudah di-query untuk search dan audit
- Menjaga relasi data tetap jelas

## Core Entities

- users
- workspaces
- workspace_members
- knowledge_items
- knowledge_categories
- knowledge_tags
- activity_logs
- ai_requests

## Modeling Notes

- Semua data utama harus terkait dengan workspace
- Data sensitif harus punya audit trail
- Struktur tabel harus siap berkembang untuk fitur AI dan pencarian

