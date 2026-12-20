const RAW_PHONE = String(import.meta.env.VITE_WHATSAPP_PHONE || '6282177715665').replace(
  /\D/g,
  ''
);

export const WHATSAPP_PHONE = RAW_PHONE.startsWith('0')
  ? `62${RAW_PHONE.slice(1)}`
  : RAW_PHONE || '6282177715665';

export const WHATSAPP_PIC_NAME =
  import.meta.env.VITE_WHATSAPP_PIC_NAME || 'Pak Dwi (PIC CV Wahana Karya)';

export function formatWhatsAppDisplay(phone = WHATSAPP_PHONE) {
  const digits = String(phone || '').replace(/\D/g, '');
  if (!digits) return '+62 821-7771-5665';
  const local = digits.startsWith('62')
    ? digits.slice(2)
    : digits.startsWith('0')
      ? digits.slice(1)
      : digits;
  const parts = local.match(/^(\d{3})(\d{4})(\d+)$/);
  return parts ? `+62 ${parts[1]}-${parts[2]}-${parts[3]}` : `+${digits}`;
}

export function getWhatsAppDirectUrl(phone = WHATSAPP_PHONE) {
  const digits = String(phone || '').replace(/\D/g, '');
  const intl = digits.startsWith('0') ? `62${digits.slice(1)}` : digits;
  return `https://wa.me/${intl || '6282177715665'}`;
}
