import { test, expect } from '@playwright/test';

test('Panel odpowiada i wyświetla stronę', async ({ page }) => {
  const response = await page.goto('./');

  expect(response?.status()).toBe(200);
  await expect(page.locator('body')).toBeVisible();
});
