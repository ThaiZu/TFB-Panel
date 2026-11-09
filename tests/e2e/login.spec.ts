import { test, expect } from '@playwright/test';

test('pracownik może zalogować się do Panelu', async ({ page }) => {
  const login = process.env.PANEL_TEST_LOGIN;
  const password = process.env.PANEL_TEST_PASSWORD;

  if (!login || !password) {
    throw new Error(
      'Ustaw PANEL_TEST_LOGIN i PANEL_TEST_PASSWORD.',
    );
  }

  await page.goto('./');

  const loginField = page.getByRole('textbox', {
    name: 'Login',
    exact: true,
  });

  await loginField.fill(login);

  await page.getByRole('textbox', {
    name: 'Password',
    exact: true,
  }).fill(password);

  await page.getByRole('button', {
    name: 'Log in',
    exact: true,
  }).click();

  await expect(loginField).toBeHidden();

  // Otwarcie menu konta.
  await page.getByRole('link', {
    name: 'x default',
    exact: true,
  }).click();

  // Potwierdzenie dostępu do funkcji zalogowanego użytkownika.
  await expect(
    page.getByRole('link', { name: /Wyloguj/ }),
  ).toBeVisible();
});
