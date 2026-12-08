# 承認ワークフロー（稟議）（`approval`） — 遷移と Kata

[alps.json](alps.json) の遷移を、どの [Kata](../../../index.md) で実装するかの対応。

| 遷移 | Kata |
|---|---|
| `doCreateRequest` `doUpdateRequest` `doAttachFile` `doDeleteRequest` | [`api-post-input-dto`](../../../kata/api-post-input-dto.md) [`file-upload-input`](../../../kata/file-upload-input.md) [`json-schema-validation`](../../../kata/json-schema-validation.md) [`api-delete-no-content`](../../../kata/api-delete-no-content.md) |
| `doSubmitRequest` `doWithdrawRequest` | [`state-transition-resource`](../../../kata/state-transition-resource.md) [`error-status-mapping`](../../../kata/error-status-mapping.md) [`defer-resource-request`](../../../kata/defer-resource-request.md) |
| `goMyRequestList` `goRequest` | [`db-read-list-pager`](../../../kata/db-read-list-pager.md) [`hal-link`](../../../kata/hal-link.md) |
| `goApprovalInbox` `goReview` | [`resource-permission-authorization`](../../../kata/resource-permission-authorization.md) [`admin-auth-boundary`](../../../kata/admin-auth-boundary.md) |
| `goApproveConfirm` `doApproveRequest` | [`admin-confirm-page`](../../../kata/admin-confirm-page.md) [`state-transition-resource`](../../../kata/state-transition-resource.md) [`db-transactional`](../../../kata/db-transactional.md) |
| `doRejectRequest` `doReturnRequest` | [`state-transition-resource`](../../../kata/state-transition-resource.md) [`aop-validation-valid`](../../../kata/aop-validation-valid.md) |
| `goHistory` | [`resource-observation-bridge`](../../../kata/resource-observation-bridge.md) [`event-extraction`](../../../kata/event-extraction.md) [`event-store-persistence`](../../../kata/event-store-persistence.md) |
