import { useEffect } from 'react'

// สาธิต StrictMode (ผู้สอน): ใน dev React รัน effect -> cleanup -> effect ซ้ำตอน mount ดู Console
// เปิดด้วย http://127.0.0.1:5173/?effectdemo
function EffectLogDemo() {
  useEffect(() => {
    console.log('effect: setup')
    return () => console.log('effect: cleanup')
  }, [])
  return <p className="summary">EffectLogDemo: ดู Console</p>
}

export default EffectLogDemo
