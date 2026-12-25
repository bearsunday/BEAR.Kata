# API Documentation Audit

## Summary
- Resources: 25
- Operations: 41
- Operations with response schema: 36
- Operations with request schema: 14
- Operations with ALPS attributes: 31

## Audit Scope
This report checks the metadata fields used by the BEAR.ApiDoc audit pass. OpenAPI summaries can be derived separately, so a `Missing operation summary` finding can remain even when `docs/openapi.json` has a non-empty `summary`. Treat it as a prompt to add explicit source summaries for the audit pass.

## Findings
### GET /account
- Missing operation summary.
- Missing ALPS attribute.

### DELETE /article
- Missing response schema.
- Missing resource class summary.
- Missing operation summary.

### GET /article
- Missing resource class summary.
- Missing operation summary.

### POST /article
- Missing resource class summary.
- Missing operation summary.

### PUT /article
- Missing resource class summary.
- Missing operation summary.

### POST /article-publish
- Missing operation summary.

### GET /articles
- Missing resource class summary.
- Missing operation summary.

### GET /auth
- Missing operation summary.
- Missing ALPS attribute.

### POST /auth
- Missing operation summary.
- Missing ALPS attribute.

### GET /author
- Missing resource class summary.
- Missing operation summary.

### POST /author
- Missing resource class summary.
- Missing operation summary.

### PUT /author
- Missing resource class summary.
- Missing operation summary.

### GET /authors
- Missing resource class summary.
- Missing operation summary.

### GET /cache/article-preview
- Missing operation summary.

### GET /cache/article-tags
- Missing operation summary.

### GET /cache/author
- Missing operation summary.

### PUT /cache/author
- Missing operation summary.

### GET /cache/author-profile
- Missing operation summary.

### GET /cache/tag
- Missing operation summary.

### PUT /cache/tag
- Missing operation summary.

### GET /categories
- Missing resource class summary.
- Missing operation summary.

### DELETE /category
- Missing response schema.
- Missing resource class summary.
- Missing operation summary.

### GET /category
- Missing resource class summary.
- Missing operation summary.

### POST /category
- Missing resource class summary.
- Missing operation summary.

### PUT /category
- Missing resource class summary.
- Missing operation summary.

### GET /crawl/articles
- Missing resource class summary.
- Missing operation summary.
- Missing ALPS attribute.

### GET /crawl/author
- Missing resource class summary.
- Missing operation summary.
- Missing ALPS attribute.

### GET /crawl/tags
- Missing resource class summary.
- Missing operation summary.
- Missing ALPS attribute.

### DELETE /media
- Missing response schema.
- Missing resource class summary.
- Missing operation summary.

### GET /media
- Missing resource class summary.
- Missing operation summary.

### POST /media
- Missing resource class summary.
- Missing operation summary.

### POST /media-upload
- Missing resource class summary.
- Missing operation summary.

### DELETE /tag
- Missing response schema.
- Missing resource class summary.
- Missing operation summary.

### GET /tag
- Missing resource class summary.
- Missing operation summary.

### POST /tag
- Missing resource class summary.
- Missing operation summary.

### GET /tags
- Missing resource class summary.
- Missing operation summary.

### GET /variations/article-as-array
- Missing operation summary.
- Missing ALPS attribute.

### GET /variations/article-raw-pdo
- Missing operation summary.
- Missing ALPS attribute.

### GET /variations/article-sql-query
- Missing operation summary.
- Missing ALPS attribute.

### GET /variations/media-stream
- Missing response schema.
- Missing operation summary.
- Missing ALPS attribute.
