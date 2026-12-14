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
  const pagination = page.getByRole('navigation', { name: 'Results pages' });
  for (const width of [320, 375, 430]) {
    await page.setViewportSize({ width, height: 740 });
    await expect(pagination).toBeVisible();
    const fitsOneRow = await pagination.evaluate(nav => {
      const visible = [...nav.children].filter(el => el.clientWidth > 0);
      return visible.length === 5 && nav.scrollWidth <= nav.clientWidth
        && visible.every(el => el.offsetTop === visible[0].offsetTop);
    });
    expect(fitsOneRow).toBe(true);
  }
  await page.setViewportSize({ width: 320, height: 740 });
  await pagination.getByRole('link', { name: '2', exact: true }).click();
  await expect(page).toHaveURL(/page=2/);
  await pagination.getByRole('link', { name: 'Next' }).click();
  await expect(pagination.locator('[aria-current="page"]')).toHaveText('3');
  await expect(pagination.getByRole('link', { name: '4', exact: true })).toBeVisible();
  await pagination.getByRole('link', { name: 'Previous' }).click();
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

test('a new seeker can complete their matching profile without a PDF', async ({ page }) => {
  await page.setViewportSize({ width: 375, height: 812 });
  await page.goto('/register');
  await page.getByText(/^job\s*seeker$/i).click();
  await page.getByRole('button', { name: 'Continue' }).click();
  await page.locator('#full_name').fill('Manual Profile');
  await page.locator('#email').fill('manual-profile@nextgig.test');
  await page.locator('#password').fill('ProfileTest123!');
  await page.locator('#password_confirmation').fill('ProfileTest123!');
  await page.locator('form button[type="submit"]').click();
  await page.getByRole('link', { name: /Complete your profile/ }).click();
  await page.getByLabel('Skills', { exact: true }).fill('PHP');
  await page.getByLabel('Years of experience').fill('2.5');
  await page.getByLabel(/Roles \(one per line/).fill('Developer\nIntern');
  await page.getByLabel('Summary', { exact: true }).fill('I build web applications.');
  await page.getByRole('button', { name: 'Save profile' }).click();
  await expect(page.getByText('Profile saved.', { exact: true }).first()).toBeVisible();
  await page.reload();
  await expect(page.getByRole('button', { name: /^Remove php$/i })).toBeVisible();
  await expect(page.getByLabel('Years of experience')).toHaveValue('2.5');
  await expect(page.getByLabel(/Roles \(one per line/)).toHaveValue('Developer\nIntern');
  await expect(page.getByLabel('Summary', { exact: true })).toHaveValue('I build web applications.');
  await page.goto('/home');
  await expect(page.getByRole('progressbar', { name: 'Profile completeness' })).toHaveJSProperty('value', 3);
  await expect(page.getByRole('link', { name: /Add resume PDF/ })).toBeVisible();
});
