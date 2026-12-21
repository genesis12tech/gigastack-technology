# ADR-0006: league/flysystem-aws-s3-v3 for off-server backups

- Status: Accepted
- Date: 2026-12-21
- Requirement IDs: NFR-10

## Context

NFR-10 asks for a nightly backup of the database and the uploads, kept off the server, with a restore
drill before launch. `spatie/laravel-backup` (already in `apps/cms`, listed in the PRD) makes the archive,
but it writes through a Laravel filesystem disk, and the CMS only has the local Flysystem adapter. A copy
on the same Hostinger account does not survive the loss of that account or server.

## Decision

Add `league/flysystem-aws-s3-v3@^3.30` to `apps/cms` (runtime). It backs the `backups` disk in
`config/filesystems.php`, which points at any S3-compatible bucket (Backblaze B2, Cloudflare R2 or AWS S3)
through `BACKUP_S3_*` env vars, with `use_path_style_endpoint` for B2 and R2. `config/backup.php` writes
there; the scheduler runs `backup:run` nightly, `backup:clean` after it and `backup:monitor` each morning.
The bucket is private, versioned, and the key can only read and write that bucket.

## Alternatives considered

- SFTP to another server (`league/flysystem-sftp-v3`): needs a second machine we would have to run.
- Pulling archives out with a scheduled GitHub Action: no new package, but artifacts expire after 90 days
  and anyone with repo access could download lead data.
- Hostinger's own daily backups only: no code, but they live with the same provider and cannot be restored
  anywhere else; we keep them as a second layer, not as the off-server copy.

## Consequences

- One more Composer package (and the AWS SDK it pulls in) to keep updated; it is only used by the backup.
- A bucket and a scoped key must exist before launch; without `BACKUP_S3_BUCKET` the backup fails loudly
  and `backup:monitor` reports it.
- The restore drill in `docs/deploy-hostinger.md` downloads the newest archive from the bucket.
