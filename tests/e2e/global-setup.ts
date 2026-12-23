import { phpFile } from './support/helpers';

export default async function globalSetup() {
  const out = phpFile('tests/e2e/support/setup.php');
  if (!out.includes('E2E_SETUP_OK')) {
    throw new Error(`Setup E2E gagal:\n${out}`);
  }
}
