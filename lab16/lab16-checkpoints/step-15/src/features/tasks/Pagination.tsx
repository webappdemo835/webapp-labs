import { Button } from '../../components/ui/Button.tsx'

export function Pagination({ page, lastPage, onPage }: { page: number; lastPage: number; onPage: (p: number) => void }) {
  if (lastPage <= 1) return null
  return (
    <nav aria-label={"เลือกหน้า"} className="mt-4 flex items-center gap-3">
      <Button variant="secondary" disabled={page <= 1} onClick={() => onPage(page - 1)}>ก่อนหน้า</Button>
      <span>{`หน้า ${page} จาก ${lastPage}`}</span>
      <Button variant="secondary" disabled={page >= lastPage} onClick={() => onPage(page + 1)}>ถัดไป</Button>
    </nav>
  )
}
