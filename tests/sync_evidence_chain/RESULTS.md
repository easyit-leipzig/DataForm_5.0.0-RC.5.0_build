# RC.5.build.0043 – E2E-Prüfprotokoll

- Status: PASSED
- Bestanden: 51/51
- Fehlgeschlagen: 0

| Prüfung | Ergebnis | Detail |
|---|---:|---|
| `route:/admin/security/password-actions/sync-acceptance.json` | PASS | GET /admin/security/password-actions/sync-acceptance.json |
| `method:passwordActionSynchronizationAcceptanceJson` | PASS | passwordActionSynchronizationAcceptanceJson |
| `route:/admin/security/password-actions/sync-acceptance-checklist.json` | PASS | GET /admin/security/password-actions/sync-acceptance-checklist.json |
| `method:passwordActionSynchronizationAcceptanceChecklistJson` | PASS | passwordActionSynchronizationAcceptanceChecklistJson |
| `route:/admin/security/password-actions/sync-consistency.json` | PASS | GET /admin/security/password-actions/sync-consistency.json |
| `method:passwordActionSynchronizationConsistencyJson` | PASS | passwordActionSynchronizationConsistencyJson |
| `route:/admin/security/password-actions/sync-acceptance-approval` | PASS | POST /admin/security/password-actions/sync-acceptance-approval |
| `method:updatePasswordActionSynchronizationAcceptanceApproval` | PASS | updatePasswordActionSynchronizationAcceptanceApproval |
| `route:/admin/security/password-actions/sync-release-readiness.json` | PASS | GET /admin/security/password-actions/sync-release-readiness.json |
| `method:passwordActionSynchronizationReleaseReadinessJson` | PASS | passwordActionSynchronizationReleaseReadinessJson |
| `route:/admin/security/password-actions/sync-approval-matrix.json` | PASS | GET /admin/security/password-actions/sync-approval-matrix.json |
| `method:passwordActionSynchronizationApprovalMatrixJson` | PASS | passwordActionSynchronizationApprovalMatrixJson |
| `route:/admin/security/password-actions/sync-acceptance-snapshot.json` | PASS | GET /admin/security/password-actions/sync-acceptance-snapshot.json |
| `method:passwordActionSynchronizationAcceptanceSnapshotJson` | PASS | passwordActionSynchronizationAcceptanceSnapshotJson |
| `route:/admin/security/password-actions/sync-build-status-transition` | PASS | POST /admin/security/password-actions/sync-build-status-transition |
| `method:updatePasswordActionSynchronizationBuildStatus` | PASS | updatePasswordActionSynchronizationBuildStatus |
| `route:/admin/security/password-actions/sync-build-status-history.json` | PASS | GET /admin/security/password-actions/sync-build-status-history.json |
| `method:passwordActionSynchronizationBuildStatusHistoryJson` | PASS | passwordActionSynchronizationBuildStatusHistoryJson |
| `route:/admin/security/password-actions/sync-transition-report.json` | PASS | GET /admin/security/password-actions/sync-transition-report.json |
| `method:passwordActionSynchronizationTransitionReportJson` | PASS | passwordActionSynchronizationTransitionReportJson |
| `route:/admin/security/password-actions/sync-repository-approval` | PASS | POST /admin/security/password-actions/sync-repository-approval |
| `method:updatePasswordActionSynchronizationRepositoryApproval` | PASS | updatePasswordActionSynchronizationRepositoryApproval |
| `route:/admin/security/password-actions/sync-repository-approval-evidence.json` | PASS | GET /admin/security/password-actions/sync-repository-approval-evidence.json |
| `method:passwordActionSynchronizationRepositoryApprovalEvidenceJson` | PASS | passwordActionSynchronizationRepositoryApprovalEvidenceJson |
| `route:/admin/security/password-actions/sync-approval-chain.json` | PASS | GET /admin/security/password-actions/sync-approval-chain.json |
| `method:passwordActionSynchronizationApprovalChainJson` | PASS | passwordActionSynchronizationApprovalChainJson |
| `route:/admin/security/password-actions/sync-signature-manifest.json` | PASS | GET /admin/security/password-actions/sync-signature-manifest.json |
| `method:passwordActionSynchronizationSignatureManifestJson` | PASS | passwordActionSynchronizationSignatureManifestJson |
| `route:/admin/security/password-actions/sync-release-gate.json` | PASS | GET /admin/security/password-actions/sync-release-gate.json |
| `method:passwordActionSynchronizationReleaseGateJson` | PASS | passwordActionSynchronizationReleaseGateJson |
| `route:/admin/security/password-actions/sync-approval-archive.json` | PASS | GET /admin/security/password-actions/sync-approval-archive.json |
| `method:passwordActionSynchronizationApprovalArchiveJson` | PASS | passwordActionSynchronizationApprovalArchiveJson |
| `route:/admin/security/password-actions/sync-build-comparison.json` | PASS | GET /admin/security/password-actions/sync-build-comparison.json |
| `method:passwordActionSynchronizationBuildComparisonJson` | PASS | passwordActionSynchronizationBuildComparisonJson |
| `route:/admin/security/password-actions/sync-evidence-integrity-index.json` | PASS | GET /admin/security/password-actions/sync-evidence-integrity-index.json |
| `method:passwordActionSynchronizationEvidenceIntegrityIndexJson` | PASS | passwordActionSynchronizationEvidenceIntegrityIndexJson |
| `route:/admin/security/password-actions/sync-evidence-chain-verification.json` | PASS | GET /admin/security/password-actions/sync-evidence-chain-verification.json |
| `method:passwordActionSynchronizationEvidenceChainVerificationJson` | PASS | passwordActionSynchronizationEvidenceChainVerificationJson |
| `version` | PASS | {"product":"DataForm","version":"5.0.0-RC.5.build.0122","channel":"work-build","build":122,"baseline":"5.0.0-RC.5.1.7","released_at":"2026-08-03","revision":"RC.5.build.0122","build_date":"2026-08-03","status":"WORK-BUILD","phase":122} |
| `status-sequence-forward` | PASS | WORK→DEV→RELEASE |
| `status-sequence-backward` | PASS | RELEASE→DEV |
| `release-gate` | PASS | Release-Gate-Bedingungen |
| `csrf-approval` | PASS | CSRF Abnahme |
| `csrf-transition` | PASS | CSRF Statuswechsel |
| `csrf-repository` | PASS | CSRF Repository-Freigabe |
| `hash-manifest` | PASS | SHA-256 Signaturmanifest |
| `hash-archive-binding` | PASS | Archivbindung |
| `integrity-index` | PASS | Integritätsindex |
| `four-eyes-review-release` | PASS | Vier-Augen-Prinzip Abnahme→RELEASE |
| `four-eyes-release-repository` | PASS | Vier-Augen-Prinzip RELEASE→Repository |
| `actor-binding` | PASS | Benutzerbindung der Freigaben |
