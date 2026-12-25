--
-- PostgreSQL database dump
--


-- Dumped from database version 18.6
-- Dumped by pg_dump version 18.6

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
-- Name: Service; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."Service" (
    service_id integer NOT NULL,
    ua_id integer,
    technician_id integer,
    speciality_id integer,
    service_problem text NOT NULL,
    service_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    service_status character varying(50) DEFAULT 'Menunggu Konfirmasi'::character varying
);


--
-- Name: Service_service_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public."Service_service_id_seq"
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: Service_service_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public."Service_service_id_seq" OWNED BY public."Service".service_id;


--
-- Name: brand; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.brand (
    brand_id integer NOT NULL,
    brand_name character varying(100) NOT NULL
);


--
-- Name: brand_brand_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.brand_brand_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: brand_brand_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.brand_brand_id_seq OWNED BY public.brand.brand_id;


--
-- Name: diagnose; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.diagnose (
    diagnose_id integer NOT NULL,
    service_id integer,
    diagnose_detail text NOT NULL,
    diagnose_solution text NOT NULL,
    diagnose_estcost numeric(12,2) NOT NULL,
    diagnose_date date DEFAULT CURRENT_DATE,
    diagnose_aprovstats character varying(30) DEFAULT 'Pending'::character varying
);


--
-- Name: diagnose_diagnose_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.diagnose_diagnose_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: diagnose_diagnose_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.diagnose_diagnose_id_seq OWNED BY public.diagnose.diagnose_id;


--
-- Name: invodet; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.invodet (
    invodet_id integer NOT NULL,
    invoice_id integer,
    invodet_name character varying(100) NOT NULL,
    invodet_desc text,
    invodet_qty integer NOT NULL,
    invodet_price numeric(12,2) NOT NULL
);


--
-- Name: invodet_invodet_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.invodet_invodet_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: invodet_invodet_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.invodet_invodet_id_seq OWNED BY public.invodet.invodet_id;


--
-- Name: invoice; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.invoice (
    invoice_id integer NOT NULL,
    service_id integer,
    invoice_date date DEFAULT CURRENT_DATE,
    invoice_servicefee numeric(12,2) NOT NULL,
    invoice_total numeric(12,2) NOT NULL,
    invoice_status character varying(30) DEFAULT 'Unpaid'::character varying
);


--
-- Name: invoice_invoice_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.invoice_invoice_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: invoice_invoice_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.invoice_invoice_id_seq OWNED BY public.invoice.invoice_id;


--
-- Name: payment; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.payment (
    payment_id integer NOT NULL,
    invoice_id integer,
    payment_method character varying(50) NOT NULL,
    payment_amount numeric(12,2) NOT NULL,
    payment_date timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    payment_proof character varying(255) NOT NULL,
    payment_status character varying(30) DEFAULT 'Pending'::character varying
);


--
-- Name: payment_payment_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.payment_payment_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: payment_payment_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.payment_payment_id_seq OWNED BY public.payment.payment_id;


--
-- Name: product; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.product (
    product_id integer NOT NULL,
    product_name character varying(100) NOT NULL
);


--
-- Name: product_product_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.product_product_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: product_product_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.product_product_id_seq OWNED BY public.product.product_id;


--
-- Name: speciality; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.speciality (
    speciality_id integer NOT NULL,
    speciality_type character varying(100) NOT NULL,
    speciality_desc text
);


--
-- Name: speciality_speciality_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.speciality_speciality_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: speciality_speciality_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.speciality_speciality_id_seq OWNED BY public.speciality.speciality_id;


--
-- Name: technician; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.technician (
    technician_id integer NOT NULL,
    technician_email character varying(100) NOT NULL,
    technician_name character varying(100) NOT NULL,
    technician_password character varying(255) NOT NULL,
    technician_contact character varying(20) NOT NULL,
    technician_status character varying(20) DEFAULT 'Active'::character varying,
    speciality_id integer
);


--
-- Name: technician_technician_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.technician_technician_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: technician_technician_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.technician_technician_id_seq OWNED BY public.technician.technician_id;


--
-- Name: user_appliances; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.user_appliances (
    ua_id integer NOT NULL,
    user_id integer,
    product_id integer,
    brand_id integer,
    ua_type character varying(100) NOT NULL,
    ua_model character varying(100) NOT NULL
);


--
-- Name: user_appliances_ua_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.user_appliances_ua_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: user_appliances_ua_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.user_appliances_ua_id_seq OWNED BY public.user_appliances.ua_id;


--
-- Name: users; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.users (
    user_id integer NOT NULL,
    user_email character varying(100) NOT NULL,
    user_name character varying(100) NOT NULL,
    user_password character varying(255) NOT NULL,
    user_contact character varying(20) NOT NULL,
    user_address text NOT NULL
);


--
-- Name: users_user_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.users_user_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: users_user_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.users_user_id_seq OWNED BY public.users.user_id;


--
-- Name: Service service_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."Service" ALTER COLUMN service_id SET DEFAULT nextval('public."Service_service_id_seq"'::regclass);


--
-- Name: brand brand_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.brand ALTER COLUMN brand_id SET DEFAULT nextval('public.brand_brand_id_seq'::regclass);


--
-- Name: diagnose diagnose_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.diagnose ALTER COLUMN diagnose_id SET DEFAULT nextval('public.diagnose_diagnose_id_seq'::regclass);


--
-- Name: invodet invodet_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invodet ALTER COLUMN invodet_id SET DEFAULT nextval('public.invodet_invodet_id_seq'::regclass);


--
-- Name: invoice invoice_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invoice ALTER COLUMN invoice_id SET DEFAULT nextval('public.invoice_invoice_id_seq'::regclass);


--
-- Name: payment payment_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payment ALTER COLUMN payment_id SET DEFAULT nextval('public.payment_payment_id_seq'::regclass);


--
-- Name: product product_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.product ALTER COLUMN product_id SET DEFAULT nextval('public.product_product_id_seq'::regclass);


--
-- Name: speciality speciality_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.speciality ALTER COLUMN speciality_id SET DEFAULT nextval('public.speciality_speciality_id_seq'::regclass);


--
-- Name: technician technician_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.technician ALTER COLUMN technician_id SET DEFAULT nextval('public.technician_technician_id_seq'::regclass);


--
-- Name: user_appliances ua_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_appliances ALTER COLUMN ua_id SET DEFAULT nextval('public.user_appliances_ua_id_seq'::regclass);


--
-- Name: users user_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users ALTER COLUMN user_id SET DEFAULT nextval('public.users_user_id_seq'::regclass);


--
-- Data for Name: Service; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public."Service" (service_id, ua_id, technician_id, speciality_id, service_problem, service_date, service_status) FROM stdin;
1	1	1	1	asdfghjkl	2026-12-09 03:50:31.979114	Selesai
2	1	1	1	hihuu	2026-12-09 04:22:23.115988	Selesai
3	1	3	3	ghj	2026-12-09 14:59:28.966975	Sedang Diperbaiki
4	1	1	1	asd	2026-12-25 06:59:56.993822	Sedang Diperbaiki
\.


--
-- Data for Name: brand; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.brand (brand_id, brand_name) FROM stdin;
1	Samsung
2	LG
3	Sharp
4	Daikin
5	Panasonic
6	Polytron
7	Electrolux
\.


--
-- Data for Name: diagnose; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.diagnose (diagnose_id, service_id, diagnose_detail, diagnose_solution, diagnose_estcost, diagnose_date, diagnose_aprovstats) FROM stdin;
1	1	asdfghjkl	asdfghjkl	75000.00	2026-12-08	Approved
2	2	asdfghjkl	asdfghjklqwe	100000.00	2026-12-08	Approved
3	3	aaa	aaaa	75000.00	2026-12-09	Approved
4	4	asdf	adas	1000000.00	2026-12-25	Approved
\.


--
-- Data for Name: invodet; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.invodet (invodet_id, invoice_id, invodet_name, invodet_desc, invodet_qty, invodet_price) FROM stdin;
\.


--
-- Data for Name: invoice; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.invoice (invoice_id, service_id, invoice_date, invoice_servicefee, invoice_total, invoice_status) FROM stdin;
2	1	2026-12-08	75000.00	75000.00	Paid
3	2	2026-12-08	100000.00	100000.00	Paid
\.


--
-- Data for Name: payment; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.payment (payment_id, invoice_id, payment_method, payment_amount, payment_date, payment_proof, payment_status) FROM stdin;
1	3	Tunai	100000.00	2026-12-08 22:25:00	aaaaaaaa	Paid
\.


--
-- Data for Name: product; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.product (product_id, product_name) FROM stdin;
1	AC
2	Kulkas
3	Mesin Cuci
4	TV
5	Microwave
6	Dispenser
7	Water Heater
\.


--
-- Data for Name: speciality; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.speciality (speciality_id, speciality_type, speciality_desc) FROM stdin;
1	Pendingin & Tata Udara	Spesialis perbaikan dan perawatan AC, Kulkas, dan Dispenser
2	Perangkat Pencuci & Pemanas	Spesialis perbaikan Mesin Cuci dan Water Heater
3	Audio Visual & Dapur Elektronik	Spesialis perbaikan TV dan Microwave
\.


--
-- Data for Name: technician; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.technician (technician_id, technician_email, technician_name, technician_password, technician_contact, technician_status, speciality_id) FROM stdin;
1	budi.tech@fixtrust.local	Budi Santoso	tech123	081234567801	Active	1
2	rina.tech@fixtrust.local	Rina Wijaya	tech234	081234567802	Active	2
3	dedi.tech@fixtrust.local	Dedi Pratama	tech345	081234567803	Active	3
\.


--
-- Data for Name: user_appliances; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.user_appliances (ua_id, user_id, product_id, brand_id, ua_type, ua_model) FROM stdin;
1	1	1	5	1 PK	abcd
\.


--
-- Data for Name: users; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.users (user_id, user_email, user_name, user_password, user_contact, user_address) FROM stdin;
1	userlah@gmail.com	Userlah	$2y$10$qbwp2lTJHhq9Bj8DExSEfugLGNh4u45Uj3XuKwtXLAhFrRu9mpoce	08123456789	Jl.AAA
2	techlah@gmail.com	techlah	$2y$10$jLO1WT9ttzj1FkAeJG8izexUZldSVrHQA/KNzXjgS4Z8yZtx2n2Rm	08234567891	Jl.BBB
\.


--
-- Name: Service_service_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public."Service_service_id_seq"', 4, true);


--
-- Name: brand_brand_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.brand_brand_id_seq', 7, true);


--
-- Name: diagnose_diagnose_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.diagnose_diagnose_id_seq', 4, true);


--
-- Name: invodet_invodet_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.invodet_invodet_id_seq', 4, true);


--
-- Name: invoice_invoice_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.invoice_invoice_id_seq', 3, true);


--
-- Name: payment_payment_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.payment_payment_id_seq', 1, true);


--
-- Name: product_product_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.product_product_id_seq', 7, true);


--
-- Name: speciality_speciality_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.speciality_speciality_id_seq', 3, true);


--
-- Name: technician_technician_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.technician_technician_id_seq', 3, true);


--
-- Name: user_appliances_ua_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.user_appliances_ua_id_seq', 1, true);


--
-- Name: users_user_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.users_user_id_seq', 2, true);


--
-- Name: Service Service_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."Service"
    ADD CONSTRAINT "Service_pkey" PRIMARY KEY (service_id);


--
-- Name: brand brand_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.brand
    ADD CONSTRAINT brand_pkey PRIMARY KEY (brand_id);


--
-- Name: diagnose diagnose_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.diagnose
    ADD CONSTRAINT diagnose_pkey PRIMARY KEY (diagnose_id);


--
-- Name: diagnose diagnose_service_id_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.diagnose
    ADD CONSTRAINT diagnose_service_id_key UNIQUE (service_id);


--
-- Name: invodet invodet_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invodet
    ADD CONSTRAINT invodet_pkey PRIMARY KEY (invodet_id);


--
-- Name: invoice invoice_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invoice
    ADD CONSTRAINT invoice_pkey PRIMARY KEY (invoice_id);


--
-- Name: invoice invoice_service_id_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invoice
    ADD CONSTRAINT invoice_service_id_key UNIQUE (service_id);


--
-- Name: payment payment_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payment
    ADD CONSTRAINT payment_pkey PRIMARY KEY (payment_id);


--
-- Name: product product_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.product
    ADD CONSTRAINT product_pkey PRIMARY KEY (product_id);


--
-- Name: speciality speciality_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.speciality
    ADD CONSTRAINT speciality_pkey PRIMARY KEY (speciality_id);


--
-- Name: technician technician_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.technician
    ADD CONSTRAINT technician_pkey PRIMARY KEY (technician_id);


--
-- Name: technician technician_technician_email_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.technician
    ADD CONSTRAINT technician_technician_email_key UNIQUE (technician_email);


--
-- Name: user_appliances user_appliances_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_appliances
    ADD CONSTRAINT user_appliances_pkey PRIMARY KEY (ua_id);


--
-- Name: users users_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (user_id);


--
-- Name: users users_user_email_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_user_email_key UNIQUE (user_email);


--
-- Name: Service Service_speciality_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."Service"
    ADD CONSTRAINT "Service_speciality_id_fkey" FOREIGN KEY (speciality_id) REFERENCES public.speciality(speciality_id) ON DELETE SET NULL;


--
-- Name: Service Service_technician_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."Service"
    ADD CONSTRAINT "Service_technician_id_fkey" FOREIGN KEY (technician_id) REFERENCES public.technician(technician_id) ON DELETE SET NULL;


--
-- Name: Service Service_ua_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."Service"
    ADD CONSTRAINT "Service_ua_id_fkey" FOREIGN KEY (ua_id) REFERENCES public.user_appliances(ua_id) ON DELETE CASCADE;


--
-- Name: diagnose diagnose_service_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.diagnose
    ADD CONSTRAINT diagnose_service_id_fkey FOREIGN KEY (service_id) REFERENCES public."Service"(service_id) ON DELETE CASCADE;


--
-- Name: invodet invodet_invoice_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invodet
    ADD CONSTRAINT invodet_invoice_id_fkey FOREIGN KEY (invoice_id) REFERENCES public.invoice(invoice_id) ON DELETE CASCADE;


--
-- Name: invoice invoice_service_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invoice
    ADD CONSTRAINT invoice_service_id_fkey FOREIGN KEY (service_id) REFERENCES public."Service"(service_id) ON DELETE CASCADE;


--
-- Name: payment payment_invoice_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payment
    ADD CONSTRAINT payment_invoice_id_fkey FOREIGN KEY (invoice_id) REFERENCES public.invoice(invoice_id) ON DELETE CASCADE;


--
-- Name: technician technician_speciality_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.technician
    ADD CONSTRAINT technician_speciality_id_fkey FOREIGN KEY (speciality_id) REFERENCES public.speciality(speciality_id) ON DELETE SET NULL;


--
-- Name: user_appliances user_appliances_brand_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_appliances
    ADD CONSTRAINT user_appliances_brand_id_fkey FOREIGN KEY (brand_id) REFERENCES public.brand(brand_id) ON DELETE RESTRICT;


--
-- Name: user_appliances user_appliances_product_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_appliances
    ADD CONSTRAINT user_appliances_product_id_fkey FOREIGN KEY (product_id) REFERENCES public.product(product_id) ON DELETE RESTRICT;


--
-- Name: user_appliances user_appliances_user_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_appliances
    ADD CONSTRAINT user_appliances_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.users(user_id) ON DELETE CASCADE;


--
-- PostgreSQL database dump complete
--


