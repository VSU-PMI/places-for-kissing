import { BrowserRouter, Navigate, Route, Routes } from 'react-router-dom';
import { AuthProvider } from './auth/AuthContext';
import { Layout } from './components/Layout';
import { RequireRole } from './components/RequireRole';
import { Afisha } from './pages/Afisha';
import { BookingPage } from './pages/BookingPage';
import { FilmPage } from './pages/FilmPage';
import { Login } from './pages/Login';
import { MyBookings } from './pages/MyBookings';
import { NotFound } from './pages/NotFound';
import { SessionPage } from './pages/SessionPage';
import { AdminLayout } from './pages/admin/AdminLayout';
import { Genres, People } from './pages/admin/Dictionary';
import { Films } from './pages/admin/Films';
import { Halls } from './pages/admin/Halls';
import { Journal } from './pages/admin/Journal';
import { Sessions } from './pages/admin/Sessions';
import { Cashier } from './pages/cashier/Cashier';

export function App() {
  return (
    <AuthProvider>
      <BrowserRouter>
        <Routes>
          <Route element={<Layout />}>
            <Route index element={<Afisha />} />
            <Route path="login" element={<Login />} />
            <Route path="films/:filmId" element={<FilmPage />} />
            <Route path="sessions/:sessionId" element={<SessionPage />} />
            <Route path="bookings" element={<RequireRole role="viewer"><MyBookings /></RequireRole>} />
            <Route path="bookings/:bookingId" element={<RequireRole><BookingPage /></RequireRole>} />
            <Route
              path="cashier"
              element={
                <RequireRole role="cashier">
                  <Cashier />
                </RequireRole>
              }
            />
            <Route path="admin" element={<RequireRole role="admin"><AdminLayout /></RequireRole>}>
              <Route index element={<Navigate to="films" replace />} />
              <Route path="films" element={<Films />} />
              <Route path="sessions" element={<Sessions />} />
              <Route path="halls" element={<Halls />} />
              <Route path="genres" element={<Genres />} />
              <Route path="people" element={<People />} />
              <Route path="journal" element={<Journal />} />
            </Route>
            <Route path="*" element={<NotFound />} />
          </Route>
        </Routes>
      </BrowserRouter>
    </AuthProvider>
  );
}
