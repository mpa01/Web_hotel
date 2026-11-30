import { Route, Routes } from 'react-router-dom';
import Layout, { RequireAuth } from './components/Layout.jsx';
import Home from './pages/Home.jsx';
import RoomTypes from './pages/RoomTypes.jsx';
import RoomTypeDetail from './pages/RoomTypeDetail.jsx';
import NotFound from './pages/NotFound.jsx';
import StayStep from './pages/booking/StayStep.jsx';
import RoomsStep from './pages/booking/RoomsStep.jsx';
import ChooseStep from './pages/booking/ChooseStep.jsx';
import SummaryStep from './pages/booking/SummaryStep.jsx';
import PaymentStep from './pages/booking/PaymentStep.jsx';
import Login from './pages/auth/Login.jsx';
import Register from './pages/auth/Register.jsx';
import ForgotPassword from './pages/auth/ForgotPassword.jsx';
import ResetPassword from './pages/auth/ResetPassword.jsx';
import MyReservations from './pages/account/MyReservations.jsx';
import ReservationDetail from './pages/account/ReservationDetail.jsx';
import Profile from './pages/account/Profile.jsx';
import AdminLayout from './pages/admin/AdminLayout.jsx';
import Dashboard from './pages/admin/Dashboard.jsx';
import Calendar from './pages/admin/Calendar.jsx';
import Reservations from './pages/admin/Reservations.jsx';
import ReservationAdmin from './pages/admin/ReservationAdmin.jsx';
import RoomTypesAdmin from './pages/admin/RoomTypesAdmin.jsx';
import RoomTypeForm from './pages/admin/RoomTypeForm.jsx';
import RoomsAdmin from './pages/admin/RoomsAdmin.jsx';
import AmenitiesAdmin from './pages/admin/AmenitiesAdmin.jsx';
import SeasonsAdmin from './pages/admin/SeasonsAdmin.jsx';
import BlocksAdmin from './pages/admin/BlocksAdmin.jsx';
import EmailsAdmin from './pages/admin/EmailsAdmin.jsx';

/**
 * Rutas de la web.
 *
 * Flujo de reserva:
 *   /reservar               1. fechas y huéspedes
 *   /reservar/habitaciones  2. ¿1 o varias habitaciones?
 *   /reservar/eleccion      3. tipo y habitación concreta (por cada habitación)
 *   /reservar/resumen       4. datos y resumen (hay que estar registrado)
 *   /reservar/pago/:code    5. pago con tarjeta (pasarela simulada)
 *   /mis-reservas/:code?pagada=1  6. confirmación
 */
export default function App() {
  return (
    <Routes>
      <Route element={<Layout />}>
        <Route index element={<Home />} />
        <Route path="habitaciones" element={<RoomTypes />} />
        <Route path="habitaciones/:slug" element={<RoomTypeDetail />} />

        <Route path="reservar" element={<StayStep />} />
        <Route path="reservar/habitaciones" element={<RoomsStep />} />
        <Route path="reservar/eleccion" element={<ChooseStep />} />
        <Route path="reservar/resumen" element={<SummaryStep />} />
        <Route path="reservar/pago/:code" element={<RequireAuth><PaymentStep /></RequireAuth>} />

        <Route path="entrar" element={<Login />} />
        <Route path="registro" element={<Register />} />
        <Route path="recuperar" element={<ForgotPassword />} />
        <Route path="reset-password" element={<ResetPassword />} />

        <Route path="mis-reservas" element={<RequireAuth><MyReservations /></RequireAuth>} />
        <Route path="mis-reservas/:code" element={<RequireAuth><ReservationDetail /></RequireAuth>} />
        <Route path="perfil" element={<RequireAuth><Profile /></RequireAuth>} />

        <Route path="*" element={<NotFound />} />
      </Route>

      {/* Panel de administración (solo en español; AdminLayout comprueba que eres admin) */}
      <Route path="admin" element={<AdminLayout />}>
        <Route index element={<Dashboard />} />
        <Route path="calendario" element={<Calendar />} />
        <Route path="reservas" element={<Reservations />} />
        <Route path="reservas/:code" element={<ReservationAdmin />} />
        <Route path="tipos" element={<RoomTypesAdmin />} />
        <Route path="tipos/:id" element={<RoomTypeForm />} />
        <Route path="habitaciones" element={<RoomsAdmin />} />
        <Route path="servicios" element={<AmenitiesAdmin />} />
        <Route path="temporadas" element={<SeasonsAdmin />} />
        <Route path="bloqueos" element={<BlocksAdmin />} />
        <Route path="buzon" element={<EmailsAdmin />} />
        <Route path="*" element={<p>Esta sección no existe.</p>} />
      </Route>
    </Routes>
  );
}
