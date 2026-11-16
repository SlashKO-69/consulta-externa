
DROP TABLE IF EXISTS
    Pago_Detalle,
    Traslado,
    Receta,
    Registro_SOAP,
    Consulta_Medica,
    Pago,
    Triaje,
    Ficha_Admision,
    Agenda,
    Arancel,
    Diagnostico,
    Convenio,
    Empleado,
    Paciente
CASCADE;

DROP SEQUENCE IF EXISTS sin_cedula_seq;
DROP SEQUENCE IF EXISTS recibo_seq;

-- =============================================================================
-- TABLAS INDEPENDIENTES
-- =============================================================================

CREATE TABLE Paciente (
    Ci               VARCHAR(20) PRIMARY KEY,
    nombre           VARCHAR(100) NOT NULL,
    paterno          VARCHAR(100) NOT NULL,
    materno          VARCHAR(100),
    celular          VARCHAR(15),
    fecha_nacimiento DATE,
    sexo             VARCHAR(10),
    direccion        VARCHAR(200),
    password         VARCHAR(255),          -- solo si el paciente crea cuenta web
    remember_token   VARCHAR(100),
    created_at       TIMESTAMP(0),
    updated_at       TIMESTAMP(0)
);

CREATE TABLE Empleado (
    Ci               VARCHAR(20) PRIMARY KEY,
    nombre           VARCHAR(100) NOT NULL,
    paterno          VARCHAR(100) NOT NULL,
    materno          VARCHAR(100),
    rol              VARCHAR(50)  NOT NULL,
    especialidad     VARCHAR(100),
    correo           VARCHAR(150) UNIQUE,
    telefono         VARCHAR(15),
    password         VARCHAR(255) NOT NULL,
    estado           VARCHAR(20)  NOT NULL DEFAULT 'activo',
    remember_token   VARCHAR(100),
    created_at       TIMESTAMP(0),
    updated_at       TIMESTAMP(0)
);

CREATE TABLE Convenio (
    id_convenio      SERIAL PRIMARY KEY,
    nombre_ins_seg   VARCHAR(150) NOT NULL,
    porcentaje       INT NOT NULL DEFAULT 0 CHECK (porcentaje BETWEEN 0 AND 100),  -- % que cubre el seguro
    estado           VARCHAR(20) DEFAULT 'activo'
);

-- Catálogo de diagnósticos frecuentes de primer nivel (CIE-10 / CIE-11).
-- No se editan ni se borran filas: para dejar de usar un diagnóstico,
-- se cambia su estado a 'inactivo' (así no se alteran las historias antiguas).
CREATE TABLE Diagnostico (
    id_diagnostico   SERIAL PRIMARY KEY,
    cie10            VARCHAR(10) NOT NULL UNIQUE,
    cie11            VARCHAR(10),
    nombre           VARCHAR(150) NOT NULL,
    grupo            VARCHAR(40) NOT NULL,
    palabras_clave   TEXT,                   -- frases separadas por coma; sirven para sugerir el diagnóstico según el SOAP
    estado           VARCHAR(20) NOT NULL DEFAULT 'activo'   -- activo / inactivo
);

-- Catálogo de precios de los servicios (módulo Pagos)
CREATE TABLE Arancel (
    id_arancel       SERIAL PRIMARY KEY,
    nombre           VARCHAR(150) NOT NULL,
    precio           NUMERIC(10,2) NOT NULL CHECK (precio >= 0),
    estado           VARCHAR(20) NOT NULL DEFAULT 'activo'   -- activo / inactivo
);

-- Contador de códigos provisionales para pacientes sin cédula (SIN-00001, ...)
CREATE SEQUENCE sin_cedula_seq;

-- Contador de números de recibo (1, 2, 3, ...)
CREATE SEQUENCE recibo_seq;

-- =============================================================================
-- TABLAS DEPENDIENTES
-- =============================================================================

-- Horario de un empleado en una fecha (agenda del personal, 24 h / 7 días).
-- Si hora_fin <= hora_inicio, el horario termina al día siguiente.
-- Los cupos solo se usan en los médicos (fichas); para el resto del personal son NULL.
CREATE TABLE Agenda (
    id_agenda        SERIAL PRIMARY KEY,
    fecha            DATE NOT NULL,
    hora_inicio      TIME NOT NULL,
    hora_fin         TIME NOT NULL,
    cupos            INT CHECK (cupos IS NULL OR cupos > 0),
    estado           VARCHAR(20) NOT NULL DEFAULT 'abierta',   -- abierta / cerrada
    ci_empleado      VARCHAR(20) NOT NULL,                     -- el empleado
    CONSTRAINT agenda_horas_distintas CHECK (hora_inicio <> hora_fin),
    FOREIGN KEY (ci_empleado) REFERENCES Empleado(Ci)
);

CREATE TABLE Ficha_Admision (
    id_ficha         SERIAL PRIMARY KEY,
    fecha            DATE,
    hora             TIME,
    estado           VARCHAR(30) NOT NULL DEFAULT 'reservada', -- reservada / admitida / en_espera / atendida / cancelada / no_asistio
    canal            VARCHAR(20) NOT NULL DEFAULT 'presencial',-- web / presencial
    numero           INT,                                      -- número de ficha dentro de la agenda
    ci_paciente      VARCHAR(20) NOT NULL,
    id_agenda        INT,
    FOREIGN KEY (ci_paciente) REFERENCES Paciente(Ci) ON UPDATE CASCADE,
    FOREIGN KEY (id_agenda) REFERENCES Agenda(id_agenda)
);

-- Un paciente no puede reservar dos veces en la misma agenda
CREATE UNIQUE INDEX ux_ficha_paciente_agenda
    ON Ficha_Admision (ci_paciente, id_agenda)
    WHERE estado <> 'cancelada';

-- El número de ficha no se repite dentro de una misma agenda
CREATE UNIQUE INDEX ux_ficha_agenda_numero
    ON Ficha_Admision (id_agenda, numero);

CREATE TABLE Triaje (
    id_triaje           SERIAL PRIMARY KEY,
    fecha               DATE,
    hora                TIME,
    peso                NUMERIC(5,2),
    altura              NUMERIC(5,2),
    temperatura         NUMERIC(4,1),
    presion_arterial    VARCHAR(10),
    frecuencia_cardiaca INT,
    imc                 NUMERIC(5,2),
    motivo_evaluacion   TEXT,
    id_ficha            INT NOT NULL,
    ci_empleado         VARCHAR(20) NOT NULL,
    FOREIGN KEY (id_ficha) REFERENCES Ficha_Admision(id_ficha),
    FOREIGN KEY (ci_empleado) REFERENCES Empleado(Ci)
);

-- Un solo triaje por ficha
CREATE UNIQUE INDEX ux_triaje_ficha ON Triaje (id_ficha);

-- Cobro de una ficha. montototal es lo que paga el paciente (ya con el descuento del seguro).
CREATE TABLE Pago (
    id_pago             SERIAL PRIMARY KEY,
    numero_recibo       INT NOT NULL UNIQUE DEFAULT nextval('recibo_seq'),  -- número correlativo del recibo
    fechapago           TIMESTAMP,
    montototal          NUMERIC(10,2),
    metodo_pago         VARCHAR(20) NOT NULL DEFAULT 'efectivo'
                        CHECK (metodo_pago IN ('efectivo', 'qr', 'seguro')),
    porcentaje_aplicado INT NOT NULL DEFAULT 0
                        CHECK (porcentaje_aplicado BETWEEN 0 AND 100),     -- % del seguro vigente al cobrar
    id_ficha            INT NOT NULL,
    id_convenio         INT,
    ci_empleado         VARCHAR(20) NOT NULL,                              -- el cajero que cobró
    FOREIGN KEY (id_ficha) REFERENCES Ficha_Admision(id_ficha),
    FOREIGN KEY (id_convenio) REFERENCES Convenio(id_convenio),
    FOREIGN KEY (ci_empleado) REFERENCES Empleado(Ci)
);

-- Un solo pago por ficha
CREATE UNIQUE INDEX ux_pago_ficha ON Pago (id_ficha);

-- Desglose de cada pago: qué servicios se cobraron y a qué precio
CREATE TABLE Pago_Detalle (
    id_detalle       SERIAL PRIMARY KEY,
    cantidad         INT NOT NULL DEFAULT 1 CHECK (cantidad > 0),
    precio_unitario  NUMERIC(10,2) NOT NULL CHECK (precio_unitario >= 0),
    subtotal         NUMERIC(10,2) NOT NULL CHECK (subtotal >= 0),
    id_pago          INT NOT NULL,
    id_arancel       INT NOT NULL,
    FOREIGN KEY (id_pago) REFERENCES Pago(id_pago) ON DELETE CASCADE,
    FOREIGN KEY (id_arancel) REFERENCES Arancel(id_arancel)
);

-- Datos generales de la consulta (el SOAP va en Registro_SOAP)
CREATE TABLE Consulta_Medica (
    id_consulta      SERIAL PRIMARY KEY,
    fecha            DATE,
    motivo           TEXT,
    tipo             VARCHAR(50),
    id_ficha         INT NOT NULL,
    ci_empleado      VARCHAR(20) NOT NULL,
    FOREIGN KEY (id_ficha) REFERENCES Ficha_Admision(id_ficha),
    FOREIGN KEY (ci_empleado) REFERENCES Empleado(Ci)
);

-- Una sola consulta por ficha
CREATE UNIQUE INDEX ux_consulta_ficha ON Consulta_Medica (id_ficha);

-- Registro clínico en formato SOAP (uno por consulta).
-- La A (análisis) es el diagnóstico elegido del catálogo.
CREATE TABLE Registro_SOAP (
    id_soap          SERIAL PRIMARY KEY,
    subjetivo        TEXT,                  -- S: lo que cuenta el paciente
    objetivo         TEXT,                  -- O: examen físico
    plan             TEXT,                  -- P: plan de tratamiento
    id_diagnostico   INT NOT NULL,          -- A: diagnóstico (CIE-10 / CIE-11)
    id_consulta      INT NOT NULL UNIQUE,   -- UNIQUE = una consulta, un SOAP
    FOREIGN KEY (id_diagnostico) REFERENCES Diagnostico(id_diagnostico),
    FOREIGN KEY (id_consulta) REFERENCES Consulta_Medica(id_consulta)
);

CREATE TABLE Receta (
    id_receta        SERIAL PRIMARY KEY,
    fecha            DATE,
    detalles         TEXT,
    id_consulta      INT NOT NULL,
    FOREIGN KEY (id_consulta) REFERENCES Consulta_Medica(id_consulta)
);

CREATE TABLE Traslado (
    id_traslado      SERIAL PRIMARY KEY,
    fecha            DATE,
    hora             TIME,
    detalle          TEXT,
    centro_envio     VARCHAR(150),
    centro_recibido  VARCHAR(150),
    id_consulta      INT NOT NULL,
    FOREIGN KEY (id_consulta) REFERENCES Consulta_Medica(id_consulta)
);

