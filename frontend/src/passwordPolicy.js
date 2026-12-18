export const PASSWORD_POLICY_HINT = 'Minimal 6 karakter, termasuk huruf besar, angka, dan simbol.';

export function passwordPolicyError(password, minimumLength = 6, label = 'Password') {
  if (Array.from(password).length < minimumLength) {
    return `${label} minimal ${minimumLength} karakter.`;
  }

  if (!/\p{Lu}/u.test(password)) {
    return `${label} harus mengandung minimal 1 huruf besar.`;
  }

  if (!/\p{N}/u.test(password)) {
    return `${label} harus mengandung minimal 1 angka.`;
  }

  if (!/[\p{P}\p{S}]/u.test(password)) {
    return `${label} harus mengandung minimal 1 simbol.`;
  }

  return '';
}
