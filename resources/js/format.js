const zone = { timeZone: 'Asia/Manila' };
const dateTime = new Intl.DateTimeFormat('en-PH', { dateStyle: 'medium', timeStyle: 'short', ...zone });
const date = new Intl.DateTimeFormat('en-PH', { dateStyle: 'medium', ...zone });

export const formatDateTime = (value) => (value ? dateTime.format(new Date(value)) : '—');

/** For plain dates such as a birthdate ("1980-02-29"). */
export const formatDate = (value) => (value ? date.format(new Date(`${value}T00:00:00+08:00`)) : '—');

export const formatSize = (bytes) => (bytes < 1024 * 1024 ? `${Math.max(1, Math.round(bytes / 1024))} KB` : `${(bytes / 1024 / 1024).toFixed(1)} MB`);
