--
-- PostgreSQL database dump
--

\restrict kbCPnkxzy1dvG8WWmjf78zNr4Fqu0ONBCwHeubRqP8nBgHSekyScmwzNMTVzS7s

-- Dumped from database version 18.4
-- Dumped by pg_dump version 18.4

-- Started on 2026-10-16 14:15:14

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- TOC entry 225 (class 1259 OID 18484)
-- Name: agenda; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.agenda (
    id_agenda integer NOT NULL,
    fecha date NOT NULL,
    hora_inicio time without time zone NOT NULL,
    hora_fin time without time zone NOT NULL,
    cupos integer NOT NULL,
    estado character varying(20) DEFAULT 'abierta'::character varying NOT NULL,
    ci_empleado character varying(20) NOT NULL,
    CONSTRAINT agenda_cupos_check CHECK ((cupos > 0))
);


--
-- TOC entry 224 (class 1259 OID 18483)
-- Name: agenda_id_agenda_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.agenda_id_agenda_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- TOC entry 5001 (class 0 OID 0)
-- Dependencies: 224
-- Name: agenda_id_agenda_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.agenda_id_agenda_seq OWNED BY public.agenda.id_agenda;


--
-- TOC entry 233 (class 1259 OID 18572)
-- Name: consulta_medica; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.consulta_medica (
    id_consulta integer NOT NULL,
    fecha date,
    subjetivo text,
    objetivo text,
    diagnostico text,
    codigo_cie character varying(20),
    plan text,
    motivo text,
    tipo character varying(50),
    id_ficha integer NOT NULL,
    ci_empleado character varying(20) NOT NULL
);


--
-- TOC entry 232 (class 1259 OID 18571)
-- Name: consulta_medica_id_consulta_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.consulta_medica_id_consulta_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- TOC entry 5002 (class 0 OID 0)
-- Dependencies: 232
-- Name: consulta_medica_id_consulta_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.consulta_medica_id_consulta_seq OWNED BY public.consulta_medica.id_consulta;


--
-- TOC entry 222 (class 1259 OID 18473)
-- Name: convenio; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.convenio (
    id_convenio integer NOT NULL,
    nombre_ins_seg character varying(150) NOT NULL,
    porcentaje integer,
    estado character varying(20) DEFAULT 'activo'::character varying
);


--
-- TOC entry 221 (class 1259 OID 18472)
-- Name: convenio_id_convenio_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.convenio_id_convenio_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- TOC entry 5003 (class 0 OID 0)
-- Dependencies: 221
-- Name: convenio_id_convenio_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.convenio_id_convenio_seq OWNED BY public.convenio.id_convenio;


--
-- TOC entry 220 (class 1259 OID 18456)
-- Name: empleado; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.empleado (
    ci character varying(20) NOT NULL,
    nombre character varying(100) NOT NULL,
    paterno character varying(100) NOT NULL,
    materno character varying(100),
    rol character varying(50) NOT NULL,
    especialidad character varying(100),
    correo character varying(150),
    telefono character varying(15),
    password character varying(255) NOT NULL,
    estado character varying(20) DEFAULT 'activo'::character varying NOT NULL,
    remember_token character varying(100),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- TOC entry 227 (class 1259 OID 18505)
-- Name: ficha_admision; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.ficha_admision (
    id_ficha integer NOT NULL,
    fecha date,
    hora time without time zone,
    estado character varying(30) DEFAULT 'reservada'::character varying NOT NULL,
    canal character varying(20) DEFAULT 'presencial'::character varying NOT NULL,
    numero integer,
    ci_paciente character varying(20) NOT NULL,
    id_agenda integer
);


--
-- TOC entry 226 (class 1259 OID 18504)
-- Name: ficha_admision_id_ficha_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.ficha_admision_id_ficha_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- TOC entry 5004 (class 0 OID 0)
-- Dependencies: 226
-- Name: ficha_admision_id_ficha_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.ficha_admision_id_ficha_seq OWNED BY public.ficha_admision.id_ficha;


--
-- TOC entry 219 (class 1259 OID 18446)
-- Name: paciente; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.paciente (
    ci character varying(20) NOT NULL,
    nombre character varying(100) NOT NULL,
    paterno character varying(100) NOT NULL,
    materno character varying(100),
    celular character varying(15),
    fecha_nacimiento date,
    sexo character varying(10),
    direccion character varying(200),
    password character varying(255),
    remember_token character varying(100),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- TOC entry 231 (class 1259 OID 18553)
-- Name: pago; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.pago (
    id_pago integer NOT NULL,
    fechapago timestamp without time zone,
    montototal numeric(10,2),
    id_ficha integer NOT NULL,
    id_convenio integer
);


--
-- TOC entry 230 (class 1259 OID 18552)
-- Name: pago_id_pago_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.pago_id_pago_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- TOC entry 5005 (class 0 OID 0)
-- Dependencies: 230
-- Name: pago_id_pago_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.pago_id_pago_seq OWNED BY public.pago.id_pago;


--
-- TOC entry 235 (class 1259 OID 18594)
-- Name: receta; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.receta (
    id_receta integer NOT NULL,
    fecha date,
    detalles text,
    id_consulta integer NOT NULL
);


--
-- TOC entry 234 (class 1259 OID 18593)
-- Name: receta_id_receta_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.receta_id_receta_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- TOC entry 5006 (class 0 OID 0)
-- Dependencies: 234
-- Name: receta_id_receta_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.receta_id_receta_seq OWNED BY public.receta.id_receta;


--
-- TOC entry 223 (class 1259 OID 18482)
-- Name: sin_cedula_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.sin_cedula_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- TOC entry 237 (class 1259 OID 18610)
-- Name: traslado; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.traslado (
    id_traslado integer NOT NULL,
    fecha date,
    hora time without time zone,
    detalle text,
    centro_envio character varying(150),
    centro_recibido character varying(150),
    id_consulta integer NOT NULL
);


--
-- TOC entry 236 (class 1259 OID 18609)
-- Name: traslado_id_traslado_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.traslado_id_traslado_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- TOC entry 5007 (class 0 OID 0)
-- Dependencies: 236
-- Name: traslado_id_traslado_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.traslado_id_traslado_seq OWNED BY public.traslado.id_traslado;


--
-- TOC entry 229 (class 1259 OID 18530)
-- Name: triaje; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.triaje (
    id_triaje integer NOT NULL,
    fecha date,
    hora time without time zone,
    peso numeric(5,2),
    altura numeric(5,2),
    temperatura numeric(4,1),
    presion_arterial character varying(10),
    frecuencia_cardiaca integer,
    imc numeric(5,2),
    motivo_evaluacion text,
    id_ficha integer NOT NULL,
    ci_empleado character varying(20) NOT NULL
);


--
-- TOC entry 228 (class 1259 OID 18529)
-- Name: triaje_id_triaje_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.triaje_id_triaje_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- TOC entry 5008 (class 0 OID 0)
-- Dependencies: 228
-- Name: triaje_id_triaje_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.triaje_id_triaje_seq OWNED BY public.triaje.id_triaje;


--
-- TOC entry 4802 (class 2604 OID 18487)
-- Name: agenda id_agenda; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.agenda ALTER COLUMN id_agenda SET DEFAULT nextval('public.agenda_id_agenda_seq'::regclass);


--
-- TOC entry 4809 (class 2604 OID 18575)
-- Name: consulta_medica id_consulta; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.consulta_medica ALTER COLUMN id_consulta SET DEFAULT nextval('public.consulta_medica_id_consulta_seq'::regclass);


--
-- TOC entry 4800 (class 2604 OID 18476)
-- Name: convenio id_convenio; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.convenio ALTER COLUMN id_convenio SET DEFAULT nextval('public.convenio_id_convenio_seq'::regclass);


--
-- TOC entry 4804 (class 2604 OID 18508)
-- Name: ficha_admision id_ficha; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ficha_admision ALTER COLUMN id_ficha SET DEFAULT nextval('public.ficha_admision_id_ficha_seq'::regclass);


--
-- TOC entry 4808 (class 2604 OID 18556)
-- Name: pago id_pago; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pago ALTER COLUMN id_pago SET DEFAULT nextval('public.pago_id_pago_seq'::regclass);


--
-- TOC entry 4810 (class 2604 OID 18597)
-- Name: receta id_receta; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.receta ALTER COLUMN id_receta SET DEFAULT nextval('public.receta_id_receta_seq'::regclass);


--
-- TOC entry 4811 (class 2604 OID 18613)
-- Name: traslado id_traslado; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.traslado ALTER COLUMN id_traslado SET DEFAULT nextval('public.traslado_id_traslado_seq'::regclass);


--
-- TOC entry 4807 (class 2604 OID 18533)
-- Name: triaje id_triaje; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.triaje ALTER COLUMN id_triaje SET DEFAULT nextval('public.triaje_id_triaje_seq'::regclass);


--
-- TOC entry 4822 (class 2606 OID 18498)
-- Name: agenda agenda_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.agenda
    ADD CONSTRAINT agenda_pkey PRIMARY KEY (id_agenda);


--
-- TOC entry 4833 (class 2606 OID 18582)
-- Name: consulta_medica consulta_medica_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.consulta_medica
    ADD CONSTRAINT consulta_medica_pkey PRIMARY KEY (id_consulta);


--
-- TOC entry 4820 (class 2606 OID 18481)
-- Name: convenio convenio_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.convenio
    ADD CONSTRAINT convenio_pkey PRIMARY KEY (id_convenio);


--
-- TOC entry 4816 (class 2606 OID 18471)
-- Name: empleado empleado_correo_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.empleado
    ADD CONSTRAINT empleado_correo_key UNIQUE (correo);


--
-- TOC entry 4818 (class 2606 OID 18469)
-- Name: empleado empleado_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.empleado
    ADD CONSTRAINT empleado_pkey PRIMARY KEY (ci);


--
-- TOC entry 4824 (class 2606 OID 18516)
-- Name: ficha_admision ficha_admision_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ficha_admision
    ADD CONSTRAINT ficha_admision_pkey PRIMARY KEY (id_ficha);


--
-- TOC entry 4814 (class 2606 OID 18455)
-- Name: paciente paciente_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.paciente
    ADD CONSTRAINT paciente_pkey PRIMARY KEY (ci);


--
-- TOC entry 4831 (class 2606 OID 18560)
-- Name: pago pago_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pago
    ADD CONSTRAINT pago_pkey PRIMARY KEY (id_pago);


--
-- TOC entry 4835 (class 2606 OID 18603)
-- Name: receta receta_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.receta
    ADD CONSTRAINT receta_pkey PRIMARY KEY (id_receta);


--
-- TOC entry 4837 (class 2606 OID 18619)
-- Name: traslado traslado_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.traslado
    ADD CONSTRAINT traslado_pkey PRIMARY KEY (id_traslado);


--
-- TOC entry 4828 (class 2606 OID 18540)
-- Name: triaje triaje_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.triaje
    ADD CONSTRAINT triaje_pkey PRIMARY KEY (id_triaje);


--
-- TOC entry 4825 (class 1259 OID 18528)
-- Name: ux_ficha_agenda_numero; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX ux_ficha_agenda_numero ON public.ficha_admision USING btree (id_agenda, numero);


--
-- TOC entry 4826 (class 1259 OID 18527)
-- Name: ux_ficha_paciente_agenda; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX ux_ficha_paciente_agenda ON public.ficha_admision USING btree (ci_paciente, id_agenda) WHERE ((estado)::text <> 'cancelada'::text);


--
-- TOC entry 4829 (class 1259 OID 18551)
-- Name: ux_triaje_ficha; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX ux_triaje_ficha ON public.triaje USING btree (id_ficha);


--
-- TOC entry 4838 (class 2606 OID 18499)
-- Name: agenda agenda_ci_empleado_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.agenda
    ADD CONSTRAINT agenda_ci_empleado_fkey FOREIGN KEY (ci_empleado) REFERENCES public.empleado(ci);


--
-- TOC entry 4845 (class 2606 OID 18588)
-- Name: consulta_medica consulta_medica_ci_empleado_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.consulta_medica
    ADD CONSTRAINT consulta_medica_ci_empleado_fkey FOREIGN KEY (ci_empleado) REFERENCES public.empleado(ci);


--
-- TOC entry 4846 (class 2606 OID 18583)
-- Name: consulta_medica consulta_medica_id_ficha_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.consulta_medica
    ADD CONSTRAINT consulta_medica_id_ficha_fkey FOREIGN KEY (id_ficha) REFERENCES public.ficha_admision(id_ficha);


--
-- TOC entry 4839 (class 2606 OID 18517)
-- Name: ficha_admision ficha_admision_ci_paciente_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ficha_admision
    ADD CONSTRAINT ficha_admision_ci_paciente_fkey FOREIGN KEY (ci_paciente) REFERENCES public.paciente(ci) ON UPDATE CASCADE;


--
-- TOC entry 4840 (class 2606 OID 18522)
-- Name: ficha_admision ficha_admision_id_agenda_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ficha_admision
    ADD CONSTRAINT ficha_admision_id_agenda_fkey FOREIGN KEY (id_agenda) REFERENCES public.agenda(id_agenda);


--
-- TOC entry 4843 (class 2606 OID 18566)
-- Name: pago pago_id_convenio_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pago
    ADD CONSTRAINT pago_id_convenio_fkey FOREIGN KEY (id_convenio) REFERENCES public.convenio(id_convenio);


--
-- TOC entry 4844 (class 2606 OID 18561)
-- Name: pago pago_id_ficha_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pago
    ADD CONSTRAINT pago_id_ficha_fkey FOREIGN KEY (id_ficha) REFERENCES public.ficha_admision(id_ficha);


--
-- TOC entry 4847 (class 2606 OID 18604)
-- Name: receta receta_id_consulta_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.receta
    ADD CONSTRAINT receta_id_consulta_fkey FOREIGN KEY (id_consulta) REFERENCES public.consulta_medica(id_consulta);


--
-- TOC entry 4848 (class 2606 OID 18620)
-- Name: traslado traslado_id_consulta_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.traslado
    ADD CONSTRAINT traslado_id_consulta_fkey FOREIGN KEY (id_consulta) REFERENCES public.consulta_medica(id_consulta);


--
-- TOC entry 4841 (class 2606 OID 18546)
-- Name: triaje triaje_ci_empleado_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.triaje
    ADD CONSTRAINT triaje_ci_empleado_fkey FOREIGN KEY (ci_empleado) REFERENCES public.empleado(ci);


--
-- TOC entry 4842 (class 2606 OID 18541)
-- Name: triaje triaje_id_ficha_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.triaje
    ADD CONSTRAINT triaje_id_ficha_fkey FOREIGN KEY (id_ficha) REFERENCES public.ficha_admision(id_ficha);


-- Completed on 2026-10-16 14:15:15

--
-- PostgreSQL database dump complete
--

\unrestrict kbCPnkxzy1dvG8WWmjf78zNr4Fqu0ONBCwHeubRqP8nBgHSekyScmwzNMTVzS7s

