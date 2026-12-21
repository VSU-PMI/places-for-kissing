import { Link } from 'react-router-dom';
import { Empty } from '../components/ui';

export function NotFound() {
  return (
    <Empty title="Такой страницы нет">
      <Link to="/">Вернуться к афише</Link>
    </Empty>
  );
}
