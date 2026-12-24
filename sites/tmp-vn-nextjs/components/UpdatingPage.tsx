import Link from 'next/link';
import styles from './UpdatingPage.module.css';

export default function UpdatingPage({title}:{title:string}){
 return <main className={styles.page} data-page-status="updating">
  <nav aria-label="Đường dẫn"><Link href="/">Trang chủ</Link><span>/</span><span>{title}</span></nav>
  <section>
   <p className={styles.label}>{title}</p>
   <h1>Đang cập nhật</h1>
   <p>Nội dung đang được cập nhật. Vui lòng quay lại sau.</p>
   <Link className={styles.button} href="/">Về trang chủ <span aria-hidden="true">→</span></Link>
  </section>
 </main>;
}
