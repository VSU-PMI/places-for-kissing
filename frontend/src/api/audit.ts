import { config } from '../config';
import { request } from '../lib/http';

export const AUDIT_TYPES = [
  { type: 'film', label: 'Фильмы', baseUrl: config.catalogUrl },
  { type: 'hall', label: 'Залы', baseUrl: config.schedulingUrl },
  { type: 'session', label: 'Сеансы', baseUrl: config.schedulingUrl },
  { type: 'booking', label: 'Продажи: брони', baseUrl: config.salesUrl },
  { type: 'ticket', label: 'Продажи: билеты', baseUrl: config.salesUrl },
] as const;

export type AuditType = (typeof AUDIT_TYPES)[number];

export interface AuditEntry {
  id: string;
  entityId: string;
  action: 'create' | 'update' | 'delete';
  actor: string;
  changedAt: string;
  changes: Record<string, { old: unknown; new: unknown }>;
}

export const auditApi = {
  journal: ({ type, baseUrl }: AuditType, offset: number, limit: number, signal?: AbortSignal) =>
    request<{ items: AuditEntry[] }>(baseUrl, `/api/v1/audit/${type}`, {
      query: { offset: String(offset), limit: String(limit) },
      signal,
    }).then((r) => r.items),
};
