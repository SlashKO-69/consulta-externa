<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared("
            CREATE TABLE Paciente (
                Ci VARCHAR(20) PRIMARY KEY,
                nombre VARCHAR(100) NOT NULL,
                paterno VARCHAR(100) NOT NULL,
                materno VARCHAR(100),
                celular VARCHAR(15),
                fecha_nacimiento DATE,
                sexo VARCHAR(10),
                direccion VARCHAR(200),
                password VARCHAR(255),
                remember_token VARCHAR(100),
                created_at TIMESTAMP(0),
                updated_at TIMESTAMP(0)
            );

            CREATE TABLE Empleado (
                Ci VARCHAR(20) PRIMARY KEY,
                nombre VARCHAR(100) NOT NULL,
                paterno VARCHAR(100) NOT NULL,
                materno VARCHAR(100),
                rol VARCHAR(50) NOT NULL,
                especialidad VARCHAR(100),
                correo VARCHAR(150) UNIQUE,
                telefono VARCHAR(15),
                password VARCHAR(255) NOT NULL,
                estado VARCHAR(20) NOT NULL DEFAULT 'activo',
                remember_token VARCHAR(100),
                created_at TIMESTAMP(0),
                updated_at TIMESTAMP(0)
            );

            CREATE TABLE Convenio (
                id_convenio SERIAL PRIMARY KEY,
                nombre_ins_seg VARCHAR(150) NOT NULL,
                porcentaje INT,
                estado VARCHAR(20) DEFAULT 'activo'
            );

            CREATE TABLE Diagnostico (
                id_diagnostico SERIAL PRIMARY KEY,
                cie10 VARCHAR(10) NOT NULL UNIQUE,
                cie11 VARCHAR(10),
                nombre VARCHAR(150) NOT NULL,
                grupo VARCHAR(40) NOT NULL,
                palabras_clave TEXT,
                estado VARCHAR(20) NOT NULL DEFAULT 'activo'
            );

            -- Se agregó IF NOT EXISTS para evitar duplicados en PostgreSQL
            CREATE SEQUENCE IF NOT EXISTS sin_cedula_seq;

            CREATE TABLE Agenda (
                id_agenda SERIAL PRIMARY KEY,
                fecha DATE NOT NULL,
                hora_inicio TIME NOT NULL,
                hora_fin TIME NOT NULL,
                cupos INT CHECK (cupos IS NULL OR cupos > 0),
                estado VARCHAR(20) NOT NULL DEFAULT 'abierta',
                ci_empleado VARCHAR(20) NOT NULL,
                CONSTRAINT agenda_horas_distintas CHECK (hora_inicio <> hora_fin),
                FOREIGN KEY (ci_empleado) REFERENCES Empleado(Ci)
            );

            CREATE TABLE Ficha_Admision (
                id_ficha SERIAL PRIMARY KEY,
                fecha DATE,
                hora TIME,
                estado VARCHAR(30) NOT NULL DEFAULT 'reservada',
                canal VARCHAR(20) NOT NULL DEFAULT 'presencial',
                numero INT,
                ci_paciente VARCHAR(20) NOT NULL,
                id_agenda INT,
                FOREIGN KEY (ci_paciente) REFERENCES Paciente(Ci) ON UPDATE CASCADE,
                FOREIGN KEY (id_agenda) REFERENCES Agenda(id_agenda)
            );

            CREATE UNIQUE INDEX ux_ficha_paciente_agenda ON Ficha_Admision (ci_paciente, id_agenda) WHERE estado <> 'cancelada';
            CREATE UNIQUE INDEX ux_ficha_agenda_numero ON Ficha_Admision (id_agenda, numero);

            CREATE TABLE Triaje (
                id_triaje SERIAL PRIMARY KEY,
                fecha DATE,
                hora TIME,
                peso NUMERIC(5,2),
                altura NUMERIC(5,2),
                temperatura NUMERIC(4,1),
                presion_arterial VARCHAR(10),
                frecuencia_cardiaca INT,
                imc NUMERIC(5,2),
                motivo_evaluacion TEXT,
                id_ficha INT NOT NULL,
                ci_empleado VARCHAR(20) NOT NULL,
                FOREIGN KEY (id_ficha) REFERENCES Ficha_Admision(id_ficha),
                FOREIGN KEY (ci_empleado) REFERENCES Empleado(Ci)
            );

            CREATE UNIQUE INDEX ux_triaje_ficha ON Triaje (id_ficha);

            CREATE TABLE Pago (
                id_pago SERIAL PRIMARY KEY,
                fechapago TIMESTAMP,
                montototal NUMERIC(10,2),
                id_ficha INT NOT NULL,
                id_convenio INT,
                FOREIGN KEY (id_ficha) REFERENCES Ficha_Admision(id_ficha),
                FOREIGN KEY (id_convenio) REFERENCES Convenio(id_convenio)
            );

            CREATE TABLE Consulta_Medica (
                id_consulta SERIAL PRIMARY KEY,
                fecha DATE,
                motivo TEXT,
                tipo VARCHAR(50),
                id_ficha INT NOT NULL,
                ci_empleado VARCHAR(20) NOT NULL,
                FOREIGN KEY (id_ficha) REFERENCES Ficha_Admision(id_ficha),
                FOREIGN KEY (ci_empleado) REFERENCES Empleado(Ci)
            );

            CREATE UNIQUE INDEX ux_consulta_ficha ON Consulta_Medica (id_ficha);

            CREATE TABLE Registro_SOAP (
                id_soap SERIAL PRIMARY KEY,
                subjetivo TEXT,
                objetivo TEXT,
                plan TEXT,
                id_diagnostico INT NOT NULL,
                id_consulta INT NOT NULL UNIQUE,
                FOREIGN KEY (id_diagnostico) REFERENCES Diagnostico(id_diagnostico),
                FOREIGN KEY (id_consulta) REFERENCES Consulta_Medica(id_consulta)
            );

            CREATE TABLE Receta (
                id_receta SERIAL PRIMARY KEY,
                fecha DATE,
                detalles TEXT,
                id_consulta INT NOT NULL,
                FOREIGN KEY (id_consulta) REFERENCES Consulta_Medica(id_consulta)
            );

            CREATE TABLE Traslado (
                id_traslado SERIAL PRIMARY KEY,
                fecha DATE,
                hora TIME,
                detalle TEXT,
                centro_envio VARCHAR(150),
                centro_recibido VARCHAR(150),
                id_consulta INT NOT NULL,
                FOREIGN KEY (id_consulta) REFERENCES Consulta_Medica(id_consulta)
            );
        ");
    }

    public function down(): void
    {
        DB::unprepared("
            DROP TABLE IF EXISTS Traslado, Receta, Registro_SOAP, Consulta_Medica, Pago, Triaje, Ficha_Admision, Agenda, Diagnostico, Convenio, Empleado, Paciente CASCADE;
            DROP SEQUENCE IF EXISTS sin_cedula_seq;
        ");
    }
};