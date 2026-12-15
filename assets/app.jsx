import "./app.css";
import { createRoot } from "react-dom/client";
import { BrowserRouter, Routes, Route, Navigate } from "react-router-dom";
import { AuthProvider, useAuth } from "./auth/AuthContext";
import ProtectedRoute from "./auth/ProtectedRoute";
import RootLayout from "./layouts/RootLayout";
import AppLayout from "./layouts/AppLayout";
import LoginPage from "./pages/login/LoginPage";
import Pendiente from "./pages/Pendiente";
import RequiereModulo from "./auth/RequiereModulo";
import PerfilPage from "./pages/perfil/PerfilPage";
import { AvisosProvider } from "./components/Avisos";
import { ConfirmarProvider } from "./components/Confirmar";
import SolicitantesPage from "./pages/solicitantes/SolicitantesPage";
import ConsultasPage from "./pages/consultas/ConsultasPage";
import EntrevistasPage from "./pages/entrevistas/EntrevistasPage";
import EntrevistaFormPage from "./pages/entrevistas/EntrevistaFormPage";
import EntrevistaDetallePage from "./pages/entrevistas/EntrevistaDetallePage";
import CasosPage from "./pages/casos/CasosPage";
import CasoDetallePage from "./pages/casos/CasoDetallePage";
import AudienciasPage from "./pages/audiencias/AudienciasPage";
import PersonalPage from "./pages/personal/PersonalPage";
import { EstudiantesPage, ProfesoresPage } from "./pages/personal/EstudiantesPage";
import ConsultaProcesoPage from "./pages/publico/ConsultaProcesoPage";
import Accesibilidad from "./components/Accesibilidad";
import EstadisticasPage from "./pages/estadisticas/EstadisticasPage";
import CalendarioPage from "./pages/calendario/CalendarioPage";
import HorarioPage from "./pages/horario/HorarioPage";
import ConvenioPage, { PracticaExternaPage } from "./pages/convenio/ConvenioPage";

// "modulo" debe coincidir con MODU_ID de TVM_MODULO; el menú y los permisos vienen de ACCESO_MODULO
const PAGINAS = [
    { modulo: "PERFIL", ruta: "/perfil", componente: PerfilPage },
    { modulo: "SOLICITANTES", ruta: "/solicitantes", componente: SolicitantesPage },
    { modulo: "CONSULTAS", ruta: "/consultas", componente: ConsultasPage },
    { modulo: "ENTREVISTAS", ruta: "/entrevistas", componente: EntrevistasPage },
    { modulo: "ENTREVISTAS", ruta: "/entrevistas/nueva", componente: EntrevistaFormPage, accion: "agregar" },
    { modulo: "ENTREVISTAS", ruta: "/entrevistas/:rad", componente: EntrevistaDetallePage },
    { modulo: "ENTREVISTAS", ruta: "/entrevistas/:rad/editar", componente: EntrevistaFormPage, accion: "agregar" },
    { modulo: "CASOS", ruta: "/casos", componente: CasosPage },
    { modulo: "CASOS", ruta: "/casos/:rad", componente: CasoDetallePage },
    { modulo: "AUDIENCIAS", ruta: "/audiencias", componente: AudienciasPage },
    { modulo: "CALENDARIO", ruta: "/calendario", componente: CalendarioPage },
    { modulo: "HORARIO", ruta: "/horario", componente: HorarioPage },
    { modulo: "PERSONAL", ruta: "/personal", componente: PersonalPage },
    { modulo: "ESTADISTICAS", ruta: "/estadisticas", componente: EstadisticasPage },
    { modulo: "ESTUDIANTES", ruta: "/estudiantes", componente: EstudiantesPage },
    { modulo: "PROFESORES", ruta: "/profesores", componente: ProfesoresPage },
    { modulo: "CONVENIO", ruta: "/convenio", componente: ConvenioPage },
    { modulo: "MICONVENIO", ruta: "/practica-externa", componente: PracticaExternaPage },
];

function Inicio() {
    const { menu } = useAuth();
    // Lo primero que ve cada rol es su trabajo pendiente (no el perfil)
    const prioridad = ["CASOS", "ENTREVISTAS", "SOLICITANTES", "ESTUDIANTES", "CONVENIO"];
    const destino = prioridad.map((m) => menu.find((x) => x.id === m)).find(Boolean) ?? menu[0];
    return <Navigate to={destino?.ruta ?? "/perfil"} replace />;
}

// En desarrollo, Vite puede ejecutar este archivo dos veces después de editarlo: la raíz se crea una sola vez
const contenedor = document.getElementById("root");
contenedor.raizSialeg ??= createRoot(contenedor);
contenedor.raizSialeg.render(
    <BrowserRouter>
        <AuthProvider>
            <AvisosProvider>
            <ConfirmarProvider>
                <Routes>
                    <Route path="/login" element={<LoginPage />} />
                    <Route path="/consulta-proceso" element={<ConsultaProcesoPage />} />
                    <Route element={<RootLayout />}>
                        <Route element={<ProtectedRoute />}>
                            <Route element={<AppLayout />}>
                                <Route path="/" element={<Inicio />} />
                                {PAGINAS.map((p) => (
                                    <Route
                                        key={p.ruta}
                                        path={p.ruta}
                                        element={
                                            <RequiereModulo modulo={p.modulo} accion={p.accion}>
                                                {p.componente ? (
                                                    <p.componente />
                                                ) : (
                                                    <Pendiente titulo={p.titulo} />
                                                )}
                                            </RequiereModulo>
                                        }
                                    />
                                ))}
                                <Route path="*" element={<Navigate to="/" replace />} />
                            </Route>
                        </Route>
                    </Route>
                </Routes>
                <Accesibilidad />
            </ConfirmarProvider>
            </AvisosProvider>
        </AuthProvider>
    </BrowserRouter>,
);
