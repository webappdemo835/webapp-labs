import { useEffect } from 'react'

// ตั้ง <title> ของแท็บตามหน้าปัจจุบัน (ซ้ำกันทุกหน้า = ผู้ใช้แยกแท็บไม่ออก)
// suffix ใส่ต่อท้ายชื่อหน้า (หน้า /about ส่ง '' เพราะชื่อหน้ามีคำว่า taskboard อยู่แล้ว)
export function useDocumentTitle(title: string, suffix = ' · taskboard'): void {
  useEffect(() => {
    document.title = `${title}${suffix}`
  }, [title, suffix])
}
