// src/api/admin.js
import apiClient from './client';

export function getUsers(page = 1) {
  return apiClient.get(`/admin/users?page=${page}`).then((res) => res.data);
}

export function blockUser(uuid, isBlocked) {
  return apiClient
    .patch(`/admin/users/${uuid}/block`, { is_blocked: isBlocked })
    .then((res) => res.data);
}

export function getAuditLogs(page = 1) {
  return apiClient.get(`/admin/audit-logs?page=${page}`).then((res) => res.data);
}