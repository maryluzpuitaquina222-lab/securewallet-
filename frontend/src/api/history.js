// src/api/history.js
import apiClient from './client';

export function getHistory(page = 1) {
  return apiClient.get(`/transactions?page=${page}`).then((res) => res.data);
}