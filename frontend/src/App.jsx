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

/**
 * Rutas de la web.
 *
 * Flujo de reserva:
 *   /reservar               1. fechas y huéspedes
 *   /reservar/habitaciones  2. ¿1 o varias habitaciones?
 *   /reservar/eleccion      3. tipo y habitación concreta (por cada habitación)
 *   /reservar/resumen       4. datos y resumen (hay que estar registrado)
 *   /reservar/pago/:code    5. pago (formulario de tarjeta en la fase 5)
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
    </Routes>
  );
}
