import { test, expect } from '@playwright/test';

async function signIn(page, role) {
  await page.goto('/login');
  await page.locator('#email').fill(role + '@nextgig.test');
  await page.locator('#password').fill('password');
  await page.getByRole('button', { name: 'Sign In', exact: true }).click();
  await expect(page).toHaveURL(/\/home$/);
}
test('jobs require authentication', async ({ page }) => {
  await page.goto('/jobs');
  await expect(page).toHaveURL(/\/login$/);
});
test('search, pagination and saved jobs work on a narrow phone', async ({ page }) => {
  await page.setViewportSize({ width: 320, height: 740 });
  await signIn(page, 'seeker');
  await page.goto('/jobs');
  await expect(page.getByRole('article').first()).toBeVisible();
  const search = page.getByRole('searchbox', { name: 'Search jobs' });
  await search.fill('A'.repeat(140));
  await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
  await search.fill('Developer');
  await page.getByRole('button', { name: 'Search', exact: true }).click();
  await expect(page).toHaveURL(/q=Developer/);
  await page.getByRole('button', { name: 'Clear all' }).click();
  await expect(page).toHaveURL(/\/jobs$/);
  await page.getByRole('link', { name: '2', exact: true }).click();
  await expect(page).toHaveURL(/page=2/);
  await page.getByRole('button', { name: /^Save / }).first().click();
  await expect(page.getByRole('button', { name: /^Unsave / })).toBeVisible();
  await page.getByRole('tab', { name: 'Saved' }).click();
  await expect(page.getByRole('article')).toHaveCount(1);
  await expect(page.getByRole('button', { name: /^Unsave / })).toBeVisible();
  await page.goto('/jobs');
  await expect(page.getByRole('article')).toHaveCount(6);
  for (const width of [320, 375, 768, 1280]) {
    await page.setViewportSize({ width, height: 850 });
    await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
    if (process.env.NEXTGIG_SCREENSHOTS && [375,1280].includes(width)) {
      await page.screenshot({ path: 'docs/jobs-' + width + '.png' });
    }
  }
});
test('employers can manage their own postings and tags', async ({ page }) => {
  await signIn(page, 'employer');
  await page.goto('/posted-jobs');
  await page.getByRole('button', { name: 'Close job' }).first().click();
  await expect(page.getByRole('button', { name: 'Reopen job' })).toBeVisible();
  await page.goto('/jobs/create');
  await page.setViewportSize({ width: 320, height: 820 });
  const tagSearch = page.getByRole('searchbox', { name: 'Search job tags' });
  const longTag = 'Skill'.repeat(12);
  await tagSearch.fill(longTag);
  await page.getByRole('button', { name: /Create and select/ }).click();
  await expect(page.getByRole('button', { name: 'Remove ' + longTag })).toBeVisible();
  await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
  await page.getByRole('searchbox', { name: 'Search job tags' }).fill('TypeScript Testing');
  await page.getByRole('button', { name: /Create and select/ }).click();
  await expect(page.getByRole('button', { name: 'Remove TypeScript Testing' })).toBeVisible();
});
