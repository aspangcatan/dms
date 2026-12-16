const zone = { timeZone: 'Asia/Manila' };
const dateTime = new Intl.DateTimeFormat('en-PH', { dateStyle: 'medium', timeStyle: 'short', ...zone });
const date = new Intl.DateTimeFormat('en-PH', { dateStyle: 'medium', ...zone });

const isoDate = new Intl.DateTimeFormat('en-CA', zone); // 2026-12-16

export const formatDateTime = (value) => (value ? dateTime.format(new Date(value)) : '—');

export const formatDate = (value) => (value ? date.format(new Date(value)) : '—');

export const formatSize = (bytes) => (bytes < 1024 * 1024 ? `${Math.max(1, Math.round(bytes / 1024))} KB` : `${(bytes / 1024 / 1024).toFixed(1)} MB`);

/** 11:59:59 PM of the same day at the hospital. */
export const endOfDay = (value) => new Date(`${isoDate.format(value)}T23:59:59+08:00`);
