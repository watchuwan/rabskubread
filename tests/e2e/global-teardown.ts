import { phpFile } from './support/helpers';

export default async function globalTeardown() {
  const out = phpFile('tests/e2e/support/cleanup.php');
  const line = out.split('\n').pop() ?? '';
  console.log(line);
  if (!line.includes('E2E_CLEANUP_OK') || !line.includes('stock_ledger_mismatch=0')) {
    throw new Error(`Cleanup E2E bermasalah: ${line}`);
  }
}
