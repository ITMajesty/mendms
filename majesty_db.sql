--
-- PostgreSQL database dump
--

\restrict sK8IFzl5gARTr5aFeZcDoCM7wRcarxZpt9PYUqV34PYrl2xIotCXiSpCg1tLdPF

-- Dumped from database version 18.3 (Ubuntu 18.3-1.pgdg24.04+1)
-- Dumped by pg_dump version 18.3 (Ubuntu 18.3-1.pgdg24.04+1)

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
-- Name: areas; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.areas (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.areas OWNER TO postgres;

--
-- Name: areas_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.areas_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.areas_id_seq OWNER TO postgres;

--
-- Name: areas_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.areas_id_seq OWNED BY public.areas.id;


--
-- Name: audit_logs; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.audit_logs (
    id bigint NOT NULL,
    user_id bigint,
    user_name character varying(255),
    user_role character varying(255),
    action character varying(255) NOT NULL,
    auditable_type character varying(255),
    auditable_id bigint,
    module character varying(255),
    old_values json,
    new_values json,
    description text,
    ip_address character varying(255),
    user_agent character varying(255),
    created_at timestamp(0) without time zone
);


ALTER TABLE public.audit_logs OWNER TO postgres;

--
-- Name: audit_logs_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.audit_logs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.audit_logs_id_seq OWNER TO postgres;

--
-- Name: audit_logs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.audit_logs_id_seq OWNED BY public.audit_logs.id;


--
-- Name: cache; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.cache (
    key character varying(255) NOT NULL,
    value text NOT NULL,
    expiration integer NOT NULL
);


ALTER TABLE public.cache OWNER TO postgres;

--
-- Name: cache_locks; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.cache_locks (
    key character varying(255) NOT NULL,
    owner character varying(255) NOT NULL,
    expiration integer NOT NULL
);


ALTER TABLE public.cache_locks OWNER TO postgres;

--
-- Name: claim_goodwill_reviews; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.claim_goodwill_reviews (
    id bigint NOT NULL,
    claim_id bigint NOT NULL,
    reviewed_by bigint NOT NULL,
    decision character varying(255) NOT NULL,
    notes text,
    reviewed_at timestamp(0) without time zone NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT claim_goodwill_reviews_decision_check CHECK (((decision)::text = ANY (ARRAY[('approved'::character varying)::text, ('rejected'::character varying)::text])))
);


ALTER TABLE public.claim_goodwill_reviews OWNER TO postgres;

--
-- Name: claim_goodwill_reviews_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.claim_goodwill_reviews_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.claim_goodwill_reviews_id_seq OWNER TO postgres;

--
-- Name: claim_goodwill_reviews_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.claim_goodwill_reviews_id_seq OWNED BY public.claim_goodwill_reviews.id;


--
-- Name: claim_replacements; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.claim_replacements (
    id bigint NOT NULL,
    claim_id bigint NOT NULL,
    old_inventory_item_id bigint NOT NULL,
    new_inventory_item_id bigint,
    processed_by bigint NOT NULL,
    status character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT claim_replacements_status_check CHECK (((status)::text = ANY (ARRAY[('pending'::character varying)::text, ('in_progress'::character varying)::text, ('completed'::character varying)::text])))
);


ALTER TABLE public.claim_replacements OWNER TO postgres;

--
-- Name: claim_replacements_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.claim_replacements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.claim_replacements_id_seq OWNER TO postgres;

--
-- Name: claim_replacements_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.claim_replacements_id_seq OWNED BY public.claim_replacements.id;


--
-- Name: claims; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.claims (
    id bigint NOT NULL,
    claim_number character varying(255) NOT NULL,
    inventory_item_id bigint NOT NULL,
    product_id bigint NOT NULL,
    claimant_id bigint NOT NULL,
    status character varying(255) DEFAULT 'PENDING'::character varying NOT NULL,
    reason text,
    photo_path character varying(255),
    decline_reason text,
    admin_notes text,
    director_notes text,
    manager_notes text,
    reviewed_by bigint,
    reviewed_at timestamp(0) without time zone,
    director_reviewed_by bigint,
    director_reviewed_at timestamp(0) without time zone,
    manager_reviewed_by bigint,
    replacement_item_id bigint,
    completed_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    damage_date date,
    delivery_date date
);


ALTER TABLE public.claims OWNER TO postgres;

--
-- Name: claims_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.claims_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.claims_id_seq OWNER TO postgres;

--
-- Name: claims_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.claims_id_seq OWNED BY public.claims.id;


--
-- Name: customer_change_requests; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.customer_change_requests (
    id bigint NOT NULL,
    customer_profile_id bigint NOT NULL,
    requested_by bigint NOT NULL,
    field_name character varying(255) NOT NULL,
    old_value text,
    new_value text,
    reason text,
    status character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    reviewed_by bigint,
    reviewed_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT customer_change_requests_status_check CHECK (((status)::text = ANY (ARRAY[('pending'::character varying)::text, ('approved'::character varying)::text, ('rejected'::character varying)::text])))
);


ALTER TABLE public.customer_change_requests OWNER TO postgres;

--
-- Name: customer_change_requests_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.customer_change_requests_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.customer_change_requests_id_seq OWNER TO postgres;

--
-- Name: customer_change_requests_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.customer_change_requests_id_seq OWNED BY public.customer_change_requests.id;


--
-- Name: customer_drm_assignments; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.customer_drm_assignments (
    id bigint NOT NULL,
    customer_profile_id bigint NOT NULL,
    drm_id bigint NOT NULL,
    assigned_by bigint NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.customer_drm_assignments OWNER TO postgres;

--
-- Name: customer_drm_assignments_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.customer_drm_assignments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.customer_drm_assignments_id_seq OWNER TO postgres;

--
-- Name: customer_drm_assignments_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.customer_drm_assignments_id_seq OWNED BY public.customer_drm_assignments.id;


--
-- Name: customer_monthly_targets; Type: TABLE; Schema: public; Owner: devmajesty
--

CREATE TABLE public.customer_monthly_targets (
    id bigint NOT NULL,
    customer_id bigint NOT NULL,
    year integer NOT NULL,
    m1 integer DEFAULT 0 NOT NULL,
    m2 integer DEFAULT 0 NOT NULL,
    m3 integer DEFAULT 0 NOT NULL,
    m4 integer DEFAULT 0 NOT NULL,
    m5 integer DEFAULT 0 NOT NULL,
    m6 integer DEFAULT 0 NOT NULL,
    m7 integer DEFAULT 0 NOT NULL,
    m8 integer DEFAULT 0 NOT NULL,
    m9 integer DEFAULT 0 NOT NULL,
    m10 integer DEFAULT 0 NOT NULL,
    m11 integer DEFAULT 0 NOT NULL,
    m12 integer DEFAULT 0 NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.customer_monthly_targets OWNER TO devmajesty;

--
-- Name: customer_monthly_targets_id_seq; Type: SEQUENCE; Schema: public; Owner: devmajesty
--

CREATE SEQUENCE public.customer_monthly_targets_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.customer_monthly_targets_id_seq OWNER TO devmajesty;

--
-- Name: customer_monthly_targets_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: devmajesty
--

ALTER SEQUENCE public.customer_monthly_targets_id_seq OWNED BY public.customer_monthly_targets.id;


--
-- Name: customer_profiles; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.customer_profiles (
    id bigint NOT NULL,
    user_id bigint NOT NULL,
    drm_id bigint,
    customer_code character varying(255),
    nama_pt character varying(255),
    company_name character varying(255),
    owner_name character varying(255),
    nik_nib character varying(255),
    npwp character varying(255),
    bidang_usaha character varying(255),
    alamat text,
    address text,
    kota character varying(255),
    city character varying(255),
    provinsi character varying(255),
    province character varying(255),
    phone character varying(255),
    email character varying(255),
    top_hari integer DEFAULT 0,
    brand_enerbion boolean DEFAULT false NOT NULL,
    brand_xinergy boolean DEFAULT false NOT NULL,
    credit_limit_1 numeric(15,2) DEFAULT '0'::numeric,
    credit_limit_2 numeric(15,2) DEFAULT '0'::numeric,
    credit_limit_3 numeric(15,2) DEFAULT '0'::numeric,
    target_perbulan_1 integer DEFAULT 0,
    target_perbulan_2 integer DEFAULT 0,
    target_perbulan_3 integer DEFAULT 0,
    kontak_owner_nama character varying(255),
    kontak_owner_telp character varying(255),
    kontak_finance_nama character varying(255),
    kontak_finance_telp character varying(255),
    kontak_purchasing_nama character varying(255),
    kontak_purchasing_telp character varying(255),
    tier_enerbion_dc character varying(255),
    tier_enerbion_mf character varying(255),
    tier_xinergy_4w character varying(255),
    referensi_dari character varying(255),
    status_tempat character varying(255),
    lama_usaha character varying(255),
    wilayah character varying(255),
    produk_on_hand text,
    keterangan text,
    doc_foto_ktp boolean DEFAULT false NOT NULL,
    doc_foto_iab boolean DEFAULT false NOT NULL,
    doc_foto_get_contact boolean DEFAULT false NOT NULL,
    doc_foto_gmaps boolean DEFAULT false NOT NULL,
    doc_foto_bersama_pemilik boolean DEFAULT false NOT NULL,
    doc_foto_tampak_dalam boolean DEFAULT false NOT NULL,
    doc_foto_tampak_depan_dekat boolean DEFAULT false NOT NULL,
    doc_foto_tampak_depan_jauh boolean DEFAULT false NOT NULL,
    doc_foto_tampak_samping boolean DEFAULT false NOT NULL,
    foto_ktp_path character varying(255),
    foto_nib_path character varying(255),
    foto_get_contact_path character varying(255),
    foto_gmaps_path character varying(255),
    foto_bersama_pemilik_path character varying(255),
    foto_tampak_dalam_path character varying(255),
    foto_tampak_depan_dekat_path character varying(255),
    foto_tampak_depan_jauh_path character varying(255),
    foto_tampak_samping_path character varying(255),
    status character varying(255) DEFAULT 'DRAFT'::character varying NOT NULL,
    approved_by_manager_id bigint,
    approved_at_manager timestamp(0) without time zone,
    approved_by_director_id bigint,
    approved_at_director timestamp(0) without time zone,
    approved_by_operasional_id bigint,
    approved_at_operasional timestamp(0) without time zone,
    approved_by_accounting_id bigint,
    approved_at_accounting timestamp(0) without time zone,
    director_approval_notes text,
    accounting_approval_notes text,
    rejection_reason text,
    revision integer DEFAULT 0 NOT NULL,
    is_locked boolean DEFAULT false NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    last_approved_data json
);


ALTER TABLE public.customer_profiles OWNER TO postgres;

--
-- Name: customer_profiles_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.customer_profiles_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.customer_profiles_id_seq OWNER TO postgres;

--
-- Name: customer_profiles_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.customer_profiles_id_seq OWNED BY public.customer_profiles.id;


--
-- Name: delivery_order_items; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.delivery_order_items (
    id bigint NOT NULL,
    delivery_order_id bigint NOT NULL,
    inventory_item_id bigint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.delivery_order_items OWNER TO postgres;

--
-- Name: delivery_order_items_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.delivery_order_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.delivery_order_items_id_seq OWNER TO postgres;

--
-- Name: delivery_order_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.delivery_order_items_id_seq OWNED BY public.delivery_order_items.id;


--
-- Name: delivery_orders; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.delivery_orders (
    id bigint NOT NULL,
    do_number character varying(255) NOT NULL,
    sales_order_id bigint NOT NULL,
    customer_id bigint NOT NULL,
    qty_ready integer DEFAULT 0 NOT NULL,
    qty_hold integer DEFAULT 0 NOT NULL,
    status character varying(255) DEFAULT 'WAITING_APPROVAL'::character varying NOT NULL,
    notes text,
    proof_delivery_path character varying(255),
    proof_arrived_path character varying(255),
    assigned_warehouse_id bigint,
    approved_by bigint,
    approved_at timestamp(0) without time zone,
    is_locked boolean DEFAULT false NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    invoice_number character varying(255),
    invoice_proof_path character varying(255),
    delivery_date date,
    CONSTRAINT delivery_orders_status_check CHECK (((status)::text = ANY (ARRAY[('WAITING_APPROVAL'::character varying)::text, ('DRAFT'::character varying)::text, ('HOLD'::character varying)::text, ('DELIVERING'::character varying)::text, ('DELIVERED'::character varying)::text, ('CANCELLED'::character varying)::text])))
);


ALTER TABLE public.delivery_orders OWNER TO postgres;

--
-- Name: delivery_orders_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.delivery_orders_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.delivery_orders_id_seq OWNER TO postgres;

--
-- Name: delivery_orders_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.delivery_orders_id_seq OWNED BY public.delivery_orders.id;


--
-- Name: failed_jobs; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.failed_jobs (
    id bigint NOT NULL,
    uuid character varying(255) NOT NULL,
    connection text NOT NULL,
    queue text NOT NULL,
    payload text NOT NULL,
    exception text NOT NULL,
    failed_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


ALTER TABLE public.failed_jobs OWNER TO postgres;

--
-- Name: failed_jobs_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.failed_jobs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.failed_jobs_id_seq OWNER TO postgres;

--
-- Name: failed_jobs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.failed_jobs_id_seq OWNED BY public.failed_jobs.id;


--
-- Name: inventory_items; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.inventory_items (
    id bigint NOT NULL,
    product_id bigint NOT NULL,
    invoice_number character varying(255),
    serial_number character varying(255),
    status character varying(255) DEFAULT 'AVAILABLE'::character varying NOT NULL,
    buyer_id bigint,
    sold_at timestamp(0) without time zone,
    warranty_start_date date,
    warranty_end_date date,
    replacement_for_item_id bigint,
    stock_in_id bigint,
    stock_out_id bigint,
    scrap_settlement_id bigint,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    reserved_for_do_id bigint
);


ALTER TABLE public.inventory_items OWNER TO postgres;

--
-- Name: inventory_items_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.inventory_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.inventory_items_id_seq OWNER TO postgres;

--
-- Name: inventory_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.inventory_items_id_seq OWNED BY public.inventory_items.id;


--
-- Name: job_batches; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.job_batches (
    id character varying(255) NOT NULL,
    name character varying(255) NOT NULL,
    total_jobs integer NOT NULL,
    pending_jobs integer NOT NULL,
    failed_jobs integer NOT NULL,
    failed_job_ids text NOT NULL,
    options text,
    cancelled_at integer,
    created_at integer NOT NULL,
    finished_at integer
);


ALTER TABLE public.job_batches OWNER TO postgres;

--
-- Name: jobs; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.jobs (
    id bigint NOT NULL,
    queue character varying(255) NOT NULL,
    payload text NOT NULL,
    attempts smallint NOT NULL,
    reserved_at integer,
    available_at integer NOT NULL,
    created_at integer NOT NULL
);


ALTER TABLE public.jobs OWNER TO postgres;

--
-- Name: jobs_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.jobs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.jobs_id_seq OWNER TO postgres;

--
-- Name: jobs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.jobs_id_seq OWNED BY public.jobs.id;


--
-- Name: market_targets; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.market_targets (
    id bigint NOT NULL,
    drm_id bigint NOT NULL,
    period character varying(255) NOT NULL,
    target_sales numeric(15,2) DEFAULT '0'::numeric NOT NULL,
    target_customers integer,
    achieved_sales numeric(15,2) DEFAULT '0'::numeric NOT NULL,
    achieved_customers integer DEFAULT 0 NOT NULL,
    notes text,
    created_by bigint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.market_targets OWNER TO postgres;

--
-- Name: market_targets_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.market_targets_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.market_targets_id_seq OWNER TO postgres;

--
-- Name: market_targets_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.market_targets_id_seq OWNED BY public.market_targets.id;


--
-- Name: menus; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.menus (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    icon character varying(255),
    route character varying(255),
    "order" integer DEFAULT 0 NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.menus OWNER TO postgres;

--
-- Name: menus_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.menus_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.menus_id_seq OWNER TO postgres;

--
-- Name: menus_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.menus_id_seq OWNED BY public.menus.id;


--
-- Name: migrations; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.migrations (
    id integer NOT NULL,
    migration character varying(255) NOT NULL,
    batch integer NOT NULL
);


ALTER TABLE public.migrations OWNER TO postgres;

--
-- Name: migrations_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.migrations_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.migrations_id_seq OWNER TO postgres;

--
-- Name: migrations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.migrations_id_seq OWNED BY public.migrations.id;


--
-- Name: notifications; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.notifications (
    id uuid NOT NULL,
    user_id bigint NOT NULL,
    type character varying(255),
    title character varying(255) NOT NULL,
    message text NOT NULL,
    data json,
    read_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.notifications OWNER TO postgres;

--
-- Name: personal_access_tokens; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.personal_access_tokens (
    id bigint NOT NULL,
    tokenable_type character varying(255) NOT NULL,
    tokenable_id bigint NOT NULL,
    name character varying(255) NOT NULL,
    token character varying(64) NOT NULL,
    abilities text,
    last_used_at timestamp(0) without time zone,
    expires_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.personal_access_tokens OWNER TO postgres;

--
-- Name: personal_access_tokens_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.personal_access_tokens_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.personal_access_tokens_id_seq OWNER TO postgres;

--
-- Name: personal_access_tokens_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.personal_access_tokens_id_seq OWNED BY public.personal_access_tokens.id;


--
-- Name: products; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.products (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    sn_code character varying(255) NOT NULL,
    category character varying(255),
    warranty_months integer DEFAULT 12 NOT NULL,
    min_stock integer DEFAULT 10 NOT NULL,
    target_monthly integer DEFAULT 0 NOT NULL,
    description text,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    brand character varying(255),
    het numeric(15,2) DEFAULT '0'::numeric
);


ALTER TABLE public.products OWNER TO postgres;

--
-- Name: products_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.products_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.products_id_seq OWNER TO postgres;

--
-- Name: products_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.products_id_seq OWNED BY public.products.id;


--
-- Name: purchase_orders; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.purchase_orders (
    id bigint NOT NULL,
    po_number character varying(255) NOT NULL,
    product_id bigint NOT NULL,
    qty integer NOT NULL,
    supplier_name character varying(255),
    status character varying(255) DEFAULT 'GENERATED'::character varying NOT NULL,
    pdf_path character varying(255),
    created_by bigint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.purchase_orders OWNER TO postgres;

--
-- Name: purchase_orders_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.purchase_orders_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.purchase_orders_id_seq OWNER TO postgres;

--
-- Name: purchase_orders_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.purchase_orders_id_seq OWNED BY public.purchase_orders.id;


--
-- Name: return_orders; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.return_orders (
    id bigint NOT NULL,
    return_number character varying(255) NOT NULL,
    distributor_id bigint NOT NULL,
    product_id bigint NOT NULL,
    qty integer DEFAULT 0 NOT NULL,
    reason text,
    status character varying(255) DEFAULT 'PENDING'::character varying NOT NULL,
    director_id bigint,
    reviewed_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    operasional_reviewed_by bigint,
    operasional_reviewed_at timestamp(0) without time zone,
    stock_in_id bigint,
    serial_numbers json
);


ALTER TABLE public.return_orders OWNER TO postgres;

--
-- Name: return_orders_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.return_orders_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.return_orders_id_seq OWNER TO postgres;

--
-- Name: return_orders_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.return_orders_id_seq OWNED BY public.return_orders.id;


--
-- Name: role_menu_permissions; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.role_menu_permissions (
    id bigint NOT NULL,
    role character varying(255) NOT NULL,
    menu_id bigint NOT NULL,
    can_read boolean DEFAULT false NOT NULL,
    can_create boolean DEFAULT false NOT NULL,
    can_update boolean DEFAULT false NOT NULL,
    can_delete boolean DEFAULT false NOT NULL,
    can_approve boolean DEFAULT false NOT NULL,
    can_reject boolean DEFAULT false NOT NULL,
    can_print boolean DEFAULT false NOT NULL,
    can_import boolean DEFAULT false NOT NULL,
    can_export boolean DEFAULT false NOT NULL,
    can_upload boolean DEFAULT false NOT NULL,
    can_edit_locked boolean DEFAULT false NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.role_menu_permissions OWNER TO postgres;

--
-- Name: role_menu_permissions_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.role_menu_permissions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.role_menu_permissions_id_seq OWNER TO postgres;

--
-- Name: role_menu_permissions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.role_menu_permissions_id_seq OWNED BY public.role_menu_permissions.id;


--
-- Name: sales_orders; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.sales_orders (
    id bigint NOT NULL,
    so_number character varying(255) NOT NULL,
    customer_id bigint NOT NULL,
    requester_id bigint NOT NULL,
    product_id bigint NOT NULL,
    qty integer NOT NULL,
    fulfilled_qty integer DEFAULT 0 NOT NULL,
    hold_qty integer DEFAULT 0 NOT NULL,
    unit_price numeric(15,2) DEFAULT '0'::numeric NOT NULL,
    total_price numeric(15,2) DEFAULT '0'::numeric NOT NULL,
    notes text,
    type character varying(255) DEFAULT 'formal'::character varying NOT NULL,
    is_scrap boolean DEFAULT false NOT NULL,
    override_scrap_price numeric(15,2),
    scrap_approved boolean,
    scrap_approved_by bigint,
    scrap_approved_at timestamp(0) without time zone,
    scrap_reject_reason text,
    status character varying(50) DEFAULT 'PENDING'::character varying NOT NULL,
    is_locked boolean DEFAULT false NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.sales_orders OWNER TO postgres;

--
-- Name: sales_orders_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.sales_orders_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.sales_orders_id_seq OWNER TO postgres;

--
-- Name: sales_orders_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.sales_orders_id_seq OWNED BY public.sales_orders.id;


--
-- Name: scrap_settlements; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.scrap_settlements (
    id bigint NOT NULL,
    user_id bigint NOT NULL,
    photo_batteries character varying(255),
    photo_transfer character varying(255),
    notes text,
    reject_reason text,
    status character varying(255) DEFAULT 'PENDING'::character varying NOT NULL,
    approved_by bigint,
    approved_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.scrap_settlements OWNER TO postgres;

--
-- Name: scrap_settlements_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.scrap_settlements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.scrap_settlements_id_seq OWNER TO postgres;

--
-- Name: scrap_settlements_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.scrap_settlements_id_seq OWNED BY public.scrap_settlements.id;


--
-- Name: sessions; Type: TABLE; Schema: public; Owner: devmajesty
--

CREATE TABLE public.sessions (
    id character varying(255) NOT NULL,
    user_id bigint,
    ip_address character varying(45),
    user_agent text,
    payload text NOT NULL,
    last_activity integer NOT NULL
);


ALTER TABLE public.sessions OWNER TO devmajesty;

--
-- Name: status_histories; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.status_histories (
    id bigint NOT NULL,
    model_type character varying(255) NOT NULL,
    model_id bigint NOT NULL,
    from_status character varying(255),
    to_status character varying(255) NOT NULL,
    changed_by bigint,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.status_histories OWNER TO postgres;

--
-- Name: status_histories_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.status_histories_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.status_histories_id_seq OWNER TO postgres;

--
-- Name: status_histories_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.status_histories_id_seq OWNED BY public.status_histories.id;


--
-- Name: stock_in_items; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.stock_in_items (
    id bigint NOT NULL,
    stock_in_id bigint NOT NULL,
    product_id bigint NOT NULL,
    inventory_item_id bigint,
    serial_number character varying(255),
    quantity integer DEFAULT 1 NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.stock_in_items OWNER TO postgres;

--
-- Name: stock_in_items_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.stock_in_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.stock_in_items_id_seq OWNER TO postgres;

--
-- Name: stock_in_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.stock_in_items_id_seq OWNED BY public.stock_in_items.id;


--
-- Name: stock_ins; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.stock_ins (
    id bigint NOT NULL,
    product_id bigint NOT NULL,
    qty integer NOT NULL,
    received_date date NOT NULL,
    source character varying(255),
    document_path character varying(255),
    po_number character varying(255),
    created_by bigint NOT NULL,
    photo character varying(255),
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.stock_ins OWNER TO postgres;

--
-- Name: stock_ins_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.stock_ins_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.stock_ins_id_seq OWNER TO postgres;

--
-- Name: stock_ins_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.stock_ins_id_seq OWNED BY public.stock_ins.id;


--
-- Name: stock_out_items; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.stock_out_items (
    id bigint NOT NULL,
    stock_out_id bigint NOT NULL,
    inventory_item_id bigint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.stock_out_items OWNER TO postgres;

--
-- Name: stock_out_items_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.stock_out_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.stock_out_items_id_seq OWNER TO postgres;

--
-- Name: stock_out_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.stock_out_items_id_seq OWNED BY public.stock_out_items.id;


--
-- Name: stock_outs; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.stock_outs (
    id bigint NOT NULL,
    product_id bigint NOT NULL,
    type character varying(255) DEFAULT 'REGULAR'::character varying NOT NULL,
    qty integer DEFAULT 0 NOT NULL,
    buyer_id bigint NOT NULL,
    sold_date date,
    proof_path character varying(255),
    invoice_prefix character varying(255),
    invoice_start_number integer,
    invoice_end_number integer,
    created_by bigint NOT NULL,
    notes text,
    photo character varying(255),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    invoice_number_external character varying(255),
    do_number character varying(255),
    invoice_proof_path character varying(255)
);


ALTER TABLE public.stock_outs OWNER TO postgres;

--
-- Name: stock_outs_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.stock_outs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.stock_outs_id_seq OWNER TO postgres;

--
-- Name: stock_outs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.stock_outs_id_seq OWNED BY public.stock_outs.id;


--
-- Name: user_areas; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.user_areas (
    id bigint NOT NULL,
    user_id bigint NOT NULL,
    area_id bigint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.user_areas OWNER TO postgres;

--
-- Name: user_areas_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.user_areas_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.user_areas_id_seq OWNER TO postgres;

--
-- Name: user_areas_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.user_areas_id_seq OWNED BY public.user_areas.id;


--
-- Name: user_menu_permissions; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.user_menu_permissions (
    id bigint NOT NULL,
    user_id bigint NOT NULL,
    menu_id bigint NOT NULL,
    can_read boolean DEFAULT false NOT NULL,
    can_create boolean DEFAULT false NOT NULL,
    can_update boolean DEFAULT false NOT NULL,
    can_delete boolean DEFAULT false NOT NULL,
    can_approve boolean DEFAULT false NOT NULL,
    can_reject boolean DEFAULT false NOT NULL,
    can_print boolean DEFAULT false NOT NULL,
    can_import boolean DEFAULT false NOT NULL,
    can_export boolean DEFAULT false NOT NULL,
    can_upload boolean DEFAULT false NOT NULL,
    can_edit_locked boolean DEFAULT false NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


ALTER TABLE public.user_menu_permissions OWNER TO postgres;

--
-- Name: user_menu_permissions_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.user_menu_permissions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.user_menu_permissions_id_seq OWNER TO postgres;

--
-- Name: user_menu_permissions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.user_menu_permissions_id_seq OWNED BY public.user_menu_permissions.id;


--
-- Name: users; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.users (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    username character varying(255) NOT NULL,
    email character varying(255),
    email_verified_at timestamp(0) without time zone,
    password character varying(255) NOT NULL,
    role character varying(255) DEFAULT 'customer'::character varying NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    phone character varying(255),
    customer_code character varying(255),
    area_id bigint,
    photo_path character varying(255),
    remember_token character varying(100),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    approval_status character varying(255) DEFAULT 'PENDING_DDM'::character varying,
    CONSTRAINT users_role_check CHECK (((role)::text = ANY (ARRAY[('developer'::character varying)::text, ('superadmin'::character varying)::text, ('direktur'::character varying)::text, ('admin_accounting'::character varying)::text, ('warehouse'::character varying)::text, ('DDM'::character varying)::text, ('DRM'::character varying)::text, ('operasional'::character varying)::text, ('customer'::character varying)::text])))
);


ALTER TABLE public.users OWNER TO postgres;

--
-- Name: users_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.users_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.users_id_seq OWNER TO postgres;

--
-- Name: users_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.users_id_seq OWNED BY public.users.id;


--
-- Name: areas id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.areas ALTER COLUMN id SET DEFAULT nextval('public.areas_id_seq'::regclass);


--
-- Name: audit_logs id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.audit_logs ALTER COLUMN id SET DEFAULT nextval('public.audit_logs_id_seq'::regclass);


--
-- Name: claim_goodwill_reviews id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.claim_goodwill_reviews ALTER COLUMN id SET DEFAULT nextval('public.claim_goodwill_reviews_id_seq'::regclass);


--
-- Name: claim_replacements id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.claim_replacements ALTER COLUMN id SET DEFAULT nextval('public.claim_replacements_id_seq'::regclass);


--
-- Name: claims id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.claims ALTER COLUMN id SET DEFAULT nextval('public.claims_id_seq'::regclass);


--
-- Name: customer_change_requests id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.customer_change_requests ALTER COLUMN id SET DEFAULT nextval('public.customer_change_requests_id_seq'::regclass);


--
-- Name: customer_drm_assignments id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.customer_drm_assignments ALTER COLUMN id SET DEFAULT nextval('public.customer_drm_assignments_id_seq'::regclass);


--
-- Name: customer_monthly_targets id; Type: DEFAULT; Schema: public; Owner: devmajesty
--

ALTER TABLE ONLY public.customer_monthly_targets ALTER COLUMN id SET DEFAULT nextval('public.customer_monthly_targets_id_seq'::regclass);


--
-- Name: customer_profiles id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.customer_profiles ALTER COLUMN id SET DEFAULT nextval('public.customer_profiles_id_seq'::regclass);


--
-- Name: delivery_order_items id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.delivery_order_items ALTER COLUMN id SET DEFAULT nextval('public.delivery_order_items_id_seq'::regclass);


--
-- Name: delivery_orders id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.delivery_orders ALTER COLUMN id SET DEFAULT nextval('public.delivery_orders_id_seq'::regclass);


--
-- Name: failed_jobs id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.failed_jobs ALTER COLUMN id SET DEFAULT nextval('public.failed_jobs_id_seq'::regclass);


--
-- Name: inventory_items id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.inventory_items ALTER COLUMN id SET DEFAULT nextval('public.inventory_items_id_seq'::regclass);


--
-- Name: jobs id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.jobs ALTER COLUMN id SET DEFAULT nextval('public.jobs_id_seq'::regclass);


--
-- Name: market_targets id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.market_targets ALTER COLUMN id SET DEFAULT nextval('public.market_targets_id_seq'::regclass);


--
-- Name: menus id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.menus ALTER COLUMN id SET DEFAULT nextval('public.menus_id_seq'::regclass);


--
-- Name: migrations id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.migrations ALTER COLUMN id SET DEFAULT nextval('public.migrations_id_seq'::regclass);


--
-- Name: personal_access_tokens id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.personal_access_tokens ALTER COLUMN id SET DEFAULT nextval('public.personal_access_tokens_id_seq'::regclass);


--
-- Name: products id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.products ALTER COLUMN id SET DEFAULT nextval('public.products_id_seq'::regclass);


--
-- Name: purchase_orders id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.purchase_orders ALTER COLUMN id SET DEFAULT nextval('public.purchase_orders_id_seq'::regclass);


--
-- Name: return_orders id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.return_orders ALTER COLUMN id SET DEFAULT nextval('public.return_orders_id_seq'::regclass);


--
-- Name: role_menu_permissions id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.role_menu_permissions ALTER COLUMN id SET DEFAULT nextval('public.role_menu_permissions_id_seq'::regclass);


--
-- Name: sales_orders id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.sales_orders ALTER COLUMN id SET DEFAULT nextval('public.sales_orders_id_seq'::regclass);


--
-- Name: scrap_settlements id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.scrap_settlements ALTER COLUMN id SET DEFAULT nextval('public.scrap_settlements_id_seq'::regclass);


--
-- Name: status_histories id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.status_histories ALTER COLUMN id SET DEFAULT nextval('public.status_histories_id_seq'::regclass);


--
-- Name: stock_in_items id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.stock_in_items ALTER COLUMN id SET DEFAULT nextval('public.stock_in_items_id_seq'::regclass);


--
-- Name: stock_ins id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.stock_ins ALTER COLUMN id SET DEFAULT nextval('public.stock_ins_id_seq'::regclass);


--
-- Name: stock_out_items id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.stock_out_items ALTER COLUMN id SET DEFAULT nextval('public.stock_out_items_id_seq'::regclass);


--
-- Name: stock_outs id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.stock_outs ALTER COLUMN id SET DEFAULT nextval('public.stock_outs_id_seq'::regclass);


--
-- Name: user_areas id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.user_areas ALTER COLUMN id SET DEFAULT nextval('public.user_areas_id_seq'::regclass);


--
-- Name: user_menu_permissions id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.user_menu_permissions ALTER COLUMN id SET DEFAULT nextval('public.user_menu_permissions_id_seq'::regclass);


--
-- Name: users id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.users ALTER COLUMN id SET DEFAULT nextval('public.users_id_seq'::regclass);


--
-- Data for Name: areas; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.areas (id, name, created_at, updated_at) FROM stdin;
1	Jakarta	2026-05-16 17:21:08	2026-05-16 17:21:08
2	Surabaya	2026-05-16 17:21:08	2026-05-16 17:21:08
3	Bandung	2026-05-16 17:21:08	2026-05-16 17:21:08
4	Medan	2026-05-16 17:21:08	2026-05-16 17:21:08
5	Semarang	2026-05-16 17:21:08	2026-05-16 17:21:08
6	Batam	2026-05-16 17:21:08	2026-05-16 17:21:08
\.


--
-- Data for Name: audit_logs; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.audit_logs (id, user_id, user_name, user_role, action, auditable_type, auditable_id, module, old_values, new_values, description, ip_address, user_agent, created_at) FROM stdin;
1	\N	System	system	created	App\\Models\\User	1	Manajemen User	\N	{"username":"developer","name":"Developer","email":"dev@majesty.com","role":"developer","area_id":1,"is_active":true,"updated_at":"2026-05-16T10:21:11.000000Z","created_at":"2026-05-16T10:21:11.000000Z","id":1}	Menambah User Developer	127.0.0.1	Symfony	2026-05-16 17:21:12
2	\N	System	system	created	App\\Models\\User	2	Manajemen User	\N	{"username":"superadmin","name":"Super Admin","email":"superadmin@majesty.com","role":"superadmin","area_id":1,"is_active":true,"updated_at":"2026-05-16T10:21:12.000000Z","created_at":"2026-05-16T10:21:12.000000Z","id":2}	Menambah User Super Admin	127.0.0.1	Symfony	2026-05-16 17:21:12
3	\N	System	system	created	App\\Models\\User	3	Manajemen User	\N	{"username":"edi","name":"Edi","email":"edi@majesty.com","role":"direktur","area_id":1,"is_active":true,"updated_at":"2026-05-16T10:21:12.000000Z","created_at":"2026-05-16T10:21:12.000000Z","id":3}	Menambah User Edi	127.0.0.1	Symfony	2026-05-16 17:21:12
4	\N	System	system	created	App\\Models\\User	4	Manajemen User	\N	{"username":"ana","name":"Ana","email":"ana@majesty.com","role":"admin_accounting","area_id":1,"is_active":true,"updated_at":"2026-05-16T10:21:12.000000Z","created_at":"2026-05-16T10:21:12.000000Z","id":4}	Menambah User Ana	127.0.0.1	Symfony	2026-05-16 17:21:12
5	\N	System	system	created	App\\Models\\User	5	Manajemen User	\N	{"username":"hendra","name":"Hendra","email":"hendra@majesty.com","role":"DDM","area_id":1,"is_active":true,"updated_at":"2026-05-16T10:21:12.000000Z","created_at":"2026-05-16T10:21:12.000000Z","id":5}	Menambah User Hendra	127.0.0.1	Symfony	2026-05-16 17:21:12
6	\N	System	system	created	App\\Models\\User	6	Manajemen User	\N	{"username":"adel","name":"Adel","email":"adel@majesty.com","role":"DRM","area_id":1,"is_active":true,"updated_at":"2026-05-16T10:21:12.000000Z","created_at":"2026-05-16T10:21:12.000000Z","id":6}	Menambah User Adel	127.0.0.1	Symfony	2026-05-16 17:21:12
7	\N	System	system	created	App\\Models\\User	7	Manajemen User	\N	{"username":"indri","name":"Indri","email":"indri@majesty.com","role":"DRM","area_id":2,"is_active":true,"updated_at":"2026-05-16T10:21:12.000000Z","created_at":"2026-05-16T10:21:12.000000Z","id":7}	Menambah User Indri	127.0.0.1	Symfony	2026-05-16 17:21:12
8	\N	System	system	created	App\\Models\\User	8	Manajemen User	\N	{"username":"agus","name":"Agus","email":"agus@majesty.com","role":"warehouse","area_id":1,"is_active":true,"updated_at":"2026-05-16T10:21:12.000000Z","created_at":"2026-05-16T10:21:12.000000Z","id":8}	Menambah User Agus	127.0.0.1	Symfony	2026-05-16 17:21:12
9	\N	System	system	created	App\\Models\\User	9	Manajemen User	\N	{"username":"reka","name":"Reka","email":"reka@customer.com","role":"customer","area_id":1,"customer_code":"CUST-001","is_active":true,"updated_at":"2026-05-16T10:21:12.000000Z","created_at":"2026-05-16T10:21:12.000000Z","id":9}	Menambah User Reka	127.0.0.1	Symfony	2026-05-16 17:21:12
\.


--
-- Data for Name: cache; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.cache (key, value, expiration) FROM stdin;
\.


--
-- Data for Name: cache_locks; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.cache_locks (key, owner, expiration) FROM stdin;
\.


--
-- Data for Name: claim_goodwill_reviews; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.claim_goodwill_reviews (id, claim_id, reviewed_by, decision, notes, reviewed_at, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: claim_replacements; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.claim_replacements (id, claim_id, old_inventory_item_id, new_inventory_item_id, processed_by, status, notes, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: claims; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.claims (id, claim_number, inventory_item_id, product_id, claimant_id, status, reason, photo_path, decline_reason, admin_notes, director_notes, manager_notes, reviewed_by, reviewed_at, director_reviewed_by, director_reviewed_at, manager_reviewed_by, replacement_item_id, completed_at, created_at, updated_at, damage_date, delivery_date) FROM stdin;
\.


--
-- Data for Name: customer_change_requests; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.customer_change_requests (id, customer_profile_id, requested_by, field_name, old_value, new_value, reason, status, reviewed_by, reviewed_at, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: customer_drm_assignments; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.customer_drm_assignments (id, customer_profile_id, drm_id, assigned_by, is_active, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: customer_monthly_targets; Type: TABLE DATA; Schema: public; Owner: devmajesty
--

COPY public.customer_monthly_targets (id, customer_id, year, m1, m2, m3, m4, m5, m6, m7, m8, m9, m10, m11, m12, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: customer_profiles; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.customer_profiles (id, user_id, drm_id, customer_code, nama_pt, company_name, owner_name, nik_nib, npwp, bidang_usaha, alamat, address, kota, city, provinsi, province, phone, email, top_hari, brand_enerbion, brand_xinergy, credit_limit_1, credit_limit_2, credit_limit_3, target_perbulan_1, target_perbulan_2, target_perbulan_3, kontak_owner_nama, kontak_owner_telp, kontak_finance_nama, kontak_finance_telp, kontak_purchasing_nama, kontak_purchasing_telp, tier_enerbion_dc, tier_enerbion_mf, tier_xinergy_4w, referensi_dari, status_tempat, lama_usaha, wilayah, produk_on_hand, keterangan, doc_foto_ktp, doc_foto_iab, doc_foto_get_contact, doc_foto_gmaps, doc_foto_bersama_pemilik, doc_foto_tampak_dalam, doc_foto_tampak_depan_dekat, doc_foto_tampak_depan_jauh, doc_foto_tampak_samping, foto_ktp_path, foto_nib_path, foto_get_contact_path, foto_gmaps_path, foto_bersama_pemilik_path, foto_tampak_dalam_path, foto_tampak_depan_dekat_path, foto_tampak_depan_jauh_path, foto_tampak_samping_path, status, approved_by_manager_id, approved_at_manager, approved_by_director_id, approved_at_director, approved_by_operasional_id, approved_at_operasional, approved_by_accounting_id, approved_at_accounting, director_approval_notes, accounting_approval_notes, rejection_reason, revision, is_locked, created_at, updated_at, last_approved_data) FROM stdin;
\.


--
-- Data for Name: delivery_order_items; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.delivery_order_items (id, delivery_order_id, inventory_item_id, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: delivery_orders; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.delivery_orders (id, do_number, sales_order_id, customer_id, qty_ready, qty_hold, status, notes, proof_delivery_path, proof_arrived_path, assigned_warehouse_id, approved_by, approved_at, is_locked, created_at, updated_at, invoice_number, invoice_proof_path, delivery_date) FROM stdin;
\.


--
-- Data for Name: failed_jobs; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.failed_jobs (id, uuid, connection, queue, payload, exception, failed_at) FROM stdin;
\.


--
-- Data for Name: inventory_items; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.inventory_items (id, product_id, invoice_number, serial_number, status, buyer_id, sold_at, warranty_start_date, warranty_end_date, replacement_for_item_id, stock_in_id, stock_out_id, scrap_settlement_id, notes, created_at, updated_at, reserved_for_do_id) FROM stdin;
\.


--
-- Data for Name: job_batches; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.job_batches (id, name, total_jobs, pending_jobs, failed_jobs, failed_job_ids, options, cancelled_at, created_at, finished_at) FROM stdin;
\.


--
-- Data for Name: jobs; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.jobs (id, queue, payload, attempts, reserved_at, available_at, created_at) FROM stdin;
\.


--
-- Data for Name: market_targets; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.market_targets (id, drm_id, period, target_sales, target_customers, achieved_sales, achieved_customers, notes, created_by, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: menus; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.menus (id, name, icon, route, "order", is_active, created_at, updated_at) FROM stdin;
1	Dashboard	LayoutDashboard	/dashboard	1	t	2026-05-16 17:21:08	2026-05-16 17:21:08
2	Inventory	Package	/inventory	2	t	2026-05-16 17:21:08	2026-05-16 17:21:08
3	Battery	BatteryCharging	/battery	3	t	2026-05-16 17:21:08	2026-05-16 17:21:08
4	Stock In	PackagePlus	/stock-in	4	t	2026-05-16 17:21:08	2026-05-16 17:21:08
5	Stock Out	PackageMinus	/stock-out	5	t	2026-05-16 17:21:08	2026-05-16 17:21:08
6	Claims	AlertCircle	/claims	6	t	2026-05-16 17:21:08	2026-05-16 17:21:08
7	Sales Orders	ShoppingCart	/sales-orders	7	t	2026-05-16 17:21:08	2026-05-16 17:21:08
8	Delivery Orders	Truck	/delivery-orders	8	t	2026-05-16 17:21:08	2026-05-16 17:21:08
9	Purchase Orders	ClipboardList	/purchase-orders	9	t	2026-05-16 17:21:08	2026-05-16 17:21:08
10	Customers	Users	/customers	10	t	2026-05-16 17:21:08	2026-05-16 17:21:08
11	Analytics	BarChart2	/analytics	11	t	2026-05-16 17:21:08	2026-05-16 17:21:08
12	Market Targets	Target	/targets	12	t	2026-05-16 17:21:08	2026-05-16 17:21:08
13	Scrap Management	Trash2	/scrap-management	13	t	2026-05-16 17:21:08	2026-05-16 17:21:08
14	Returns	RotateCcw	/returns	14	t	2026-05-16 17:21:08	2026-05-16 17:21:08
15	Users	UserCog	/users	99	t	2026-05-16 17:21:08	2026-05-16 17:21:08
16	Audit Log	ScrollText	/audit-logs	100	t	2026-05-16 17:21:08	2026-05-16 17:21:08
\.


--
-- Data for Name: migrations; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.migrations (id, migration, batch) FROM stdin;
1	0001_01_01_000000_create_areas_table	1
2	0001_01_01_000001_create_users_table	1
3	0001_01_01_000002_create_cache_table	1
4	0001_01_01_000003_create_personal_access_tokens_table	1
5	2024_01_02_000001_create_products_table	1
6	2024_01_02_000002_create_stock_ins_table	1
7	2024_01_02_000003_create_stock_outs_table	1
8	2024_01_02_000004_create_inventory_items_table	1
9	2024_01_02_000005_create_claims_table	1
10	2024_01_02_000006_create_sales_orders_table	1
11	2024_01_02_000007_create_purchase_orders_table	1
12	2024_01_02_000008_create_notifications_table	1
13	2024_01_02_000009_create_menus_tables	1
14	2024_01_02_000010_update_so_and_create_do_tables	1
15	2026_04_22_000001_add_customer_fields_to_users_table	1
16	2026_04_22_000002_create_customer_profiles_table	1
17	2026_04_22_000003_add_po_number_to_stock_ins_table	1
18	2026_04_22_000004_add_scrap_approval_to_sales_orders_table	1
19	2026_04_22_000005_add_photo_to_stock_tables	1
20	2026_04_22_000006_create_scrap_settlements_table	1
21	2026_04_22_000007_update_inventory_items_for_scrap	1
22	2026_04_22_100000_drop_inventory_items_status_check	1
23	2026_04_22_100001_drop_claims_status_check	1
24	2026_04_27_000001_reorder_scrap_and_roles_menu	1
25	2026_04_27_120000_create_return_orders_table	1
26	2026_05_05_000001_create_audit_logs_table	1
27	2026_05_05_000002_add_developer_role_to_users	1
28	2026_05_06_000001_add_serial_number_to_inventory_items	1
29	2026_05_06_110000_drop_unique_from_sales_orders_so_number	1
30	2026_05_06_120000_drop_status_check_from_delivery_orders	1
31	2026_05_06_120001_drop_status_check_from_sales_orders	1
32	2026_05_06_130000_add_proofs_to_delivery_orders	1
33	2026_05_06_140000_drop_unique_from_po_number	1
34	2026_05_11_000001_add_reject_reason_to_scrap_settlements_table	1
35	2026_05_11_000002_add_photo_path_to_claims_table	1
36	2026_05_11_000003_create_user_menu_permissions_table	1
37	2026_05_11_000004_update_users_role_and_username	1
38	2026_05_11_000005_create_user_multi_access_tables	1
39	2026_05_11_000010_update_customer_profiles_approval_workflow	1
40	2026_05_11_223000_update_menu_order_and_cleanup	1
41	2026_05_12_000000_add_drm_id_to_customer_profiles_table	1
42	2026_05_12_000001_update_users_role_check_constraint	1
43	2026_05_12_044200_sync_user_permissions_from_roles	1
44	2026_05_12_050000_fix_battery_permissions_for_all	1
45	2026_05_12_101500_add_notes_to_delivery_orders_table	1
46	2026_05_12_201500_add_type_to_stock_outs_table	1
47	2026_05_12_230000_rename_distribusi_to_customer	1
48	2026_05_13_000001_create_permission_tables	1
49	2026_05_13_000002_create_audit_and_history_tables	1
50	2026_05_13_000003_create_customer_tables	1
51	2026_05_13_000004_create_operational_tables	1
52	2026_05_13_000005_make_top_hari_nullable	1
53	2026_05_13_000006_add_brand_to_products_table	1
54	2026_05_13_000007_make_business_fields_nullable	1
55	2026_05_13_000008_comprehensive_customer_profile_fix	1
56	2026_05_13_000009_drop_status_check_constraint	1
57	2026_05_13_000010_change_customer_profile_status_to_string	1
58	2026_05_13_000011_add_approval_status_to_users_table	1
59	2026_05_13_000012_add_last_approved_data_to_customer_profiles_table	1
60	2026_05_16_154900_add_reserved_for_do_id_to_inventory_items_table	2
61	2026_05_16_191240_create_sessions_table	2
62	2026_05_19_000001_add_invoice_to_delivery_orders_table	2
63	2026_05_19_000002_add_invoice_external_to_stock_outs_table	2
64	2026_05_19_000003_add_invoice_proof_path_to_stock_outs_table	2
65	2026_05_19_000004_populate_brand_in_products_table	2
66	2026_05_20_000001_add_damage_date_and_delivery_date_to_claims_table	2
67	2026_05_20_000002_create_customer_monthly_targets_table	2
68	2026_05_21_000001_add_operasional_review_to_return_orders	2
69	2026_05_21_000002_add_het_to_products_table	2
70	2026_05_21_180000_drop_sales_orders_status_check_and_add_return	2
\.


--
-- Data for Name: notifications; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.notifications (id, user_id, type, title, message, data, read_at, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: personal_access_tokens; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.personal_access_tokens (id, tokenable_type, tokenable_id, name, token, abilities, last_used_at, expires_at, created_at, updated_at) FROM stdin;
1	App\\Models\\User	2	auth-token	d3cd905a15e2cc8bb3c747690a3f0ccb75b9d3650c1a9d8486883d555297c7f9	["*"]	2026-05-16 17:22:20	\N	2026-05-16 17:21:18	2026-05-16 17:22:20
2	App\\Models\\User	1	auth-token	8701dad98953e9e8307c59809c6c82317501e843f82e1536bafc9f76502bfa9c	["*"]	2026-05-29 01:29:04	\N	2026-05-29 01:29:02	2026-05-29 01:29:04
3	App\\Models\\User	2	auth-token	3be9c53f7e7f01235c0028c7b87ffaba22e41d51fbfce8f958fa0fb9b1b7044f	["*"]	2026-05-29 01:32:16	\N	2026-05-29 01:29:14	2026-05-29 01:32:16
\.


--
-- Data for Name: products; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.products (id, name, sn_code, category, warranty_months, min_stock, target_monthly, description, is_active, created_at, updated_at, brand, het) FROM stdin;
\.


--
-- Data for Name: purchase_orders; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.purchase_orders (id, po_number, product_id, qty, supplier_name, status, pdf_path, created_by, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: return_orders; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.return_orders (id, return_number, distributor_id, product_id, qty, reason, status, director_id, reviewed_at, created_at, updated_at, operasional_reviewed_by, operasional_reviewed_at, stock_in_id, serial_numbers) FROM stdin;
\.


--
-- Data for Name: role_menu_permissions; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.role_menu_permissions (id, role, menu_id, can_read, can_create, can_update, can_delete, can_approve, can_reject, can_print, can_import, can_export, can_upload, can_edit_locked, created_at, updated_at) FROM stdin;
1	developer	1	t	t	t	t	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
2	developer	2	t	t	t	t	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
3	developer	3	t	t	t	t	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
4	developer	4	t	t	t	t	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
5	developer	5	t	t	t	t	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
6	developer	6	t	t	t	t	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
7	developer	7	t	t	t	t	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
8	developer	8	t	t	t	t	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
9	developer	9	t	t	t	t	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
10	developer	10	t	t	t	t	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
11	developer	11	t	t	t	t	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
12	developer	12	t	t	t	t	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
13	developer	13	t	t	t	t	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
14	developer	14	t	t	t	t	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
15	developer	15	t	t	t	t	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
16	developer	16	t	t	t	t	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
17	superadmin	1	t	t	t	f	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
18	superadmin	2	t	t	t	f	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
19	superadmin	3	t	t	t	f	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
20	superadmin	4	t	t	t	f	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
21	superadmin	5	t	t	t	f	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
22	superadmin	6	t	t	t	f	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
23	superadmin	7	t	t	t	f	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
24	superadmin	8	t	t	t	f	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
25	superadmin	9	t	t	t	f	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
26	superadmin	10	t	t	t	f	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
27	superadmin	11	t	t	t	f	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
28	superadmin	12	t	t	t	f	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
29	superadmin	13	t	t	t	f	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
30	superadmin	14	t	t	t	f	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
31	superadmin	15	t	t	t	f	t	t	t	t	t	t	t	2026-05-16 17:21:08	2026-05-16 17:21:08
32	superadmin	16	t	f	f	f	f	f	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
33	direktur	1	t	f	f	f	t	t	t	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
34	direktur	2	t	f	f	f	f	f	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
35	direktur	3	t	f	f	f	f	f	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
36	direktur	4	t	f	f	f	f	f	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
37	direktur	5	t	f	f	f	f	f	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
38	direktur	6	t	f	f	f	t	t	t	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
39	direktur	7	t	f	f	f	t	t	t	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
40	direktur	8	t	f	f	f	f	f	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
41	direktur	9	t	f	f	f	t	t	t	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
42	direktur	10	t	f	f	f	t	t	t	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
43	direktur	11	t	f	f	f	f	f	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
44	direktur	12	t	f	f	f	f	f	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
45	direktur	13	t	f	f	f	f	f	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
46	direktur	14	t	f	f	f	t	t	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
47	direktur	15	t	t	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
48	direktur	16	t	f	f	f	f	f	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
49	admin_accounting	1	t	f	f	f	f	f	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
50	admin_accounting	2	t	f	f	f	f	f	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
51	admin_accounting	3	t	f	f	f	f	f	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
52	admin_accounting	4	t	f	f	f	f	f	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
53	admin_accounting	5	t	f	f	f	f	f	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
54	admin_accounting	6	t	f	f	f	f	f	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
55	admin_accounting	7	t	f	f	f	t	t	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
56	admin_accounting	8	t	f	f	f	f	f	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
57	admin_accounting	9	t	f	f	f	t	t	t	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
58	admin_accounting	10	t	f	f	f	t	t	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
59	admin_accounting	11	t	f	f	f	f	f	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
60	admin_accounting	12	t	f	f	f	f	f	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
61	admin_accounting	13	t	f	f	f	f	f	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
62	admin_accounting	14	t	f	f	f	t	t	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
63	admin_accounting	15	t	t	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
64	admin_accounting	16	t	f	f	f	f	f	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
65	warehouse	1	t	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
66	warehouse	2	t	t	f	f	f	f	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
67	warehouse	3	t	f	f	f	f	f	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
68	warehouse	4	t	t	t	f	f	f	f	t	t	t	f	2026-05-16 17:21:08	2026-05-16 17:21:08
69	warehouse	5	t	f	t	f	f	f	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
70	warehouse	6	t	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
71	warehouse	7	t	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
72	warehouse	8	t	f	f	f	f	f	f	f	f	t	f	2026-05-16 17:21:08	2026-05-16 17:21:08
73	warehouse	9	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
74	warehouse	10	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
75	warehouse	11	t	f	f	f	f	f	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
76	warehouse	12	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
77	warehouse	13	t	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
78	warehouse	14	t	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
79	warehouse	15	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
80	warehouse	16	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
81	DDM	1	t	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
82	DDM	2	t	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
83	DDM	3	t	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
84	DDM	4	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
85	DDM	5	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
86	DDM	6	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
87	DDM	7	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
88	DDM	8	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
89	DDM	9	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
90	DDM	10	t	t	t	f	t	t	t	t	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
91	DDM	11	t	f	f	f	f	f	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
92	DDM	12	t	t	t	f	f	f	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
93	DDM	13	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
94	DDM	14	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
95	DDM	15	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
96	DDM	16	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
97	DRM	1	t	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
98	DRM	2	t	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
99	DRM	3	t	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
100	DRM	4	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
101	DRM	5	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
102	DRM	6	t	t	f	f	f	f	t	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
103	DRM	7	t	t	f	f	f	f	t	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
104	DRM	8	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
105	DRM	9	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
106	DRM	10	t	f	t	f	f	f	t	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
107	DRM	11	t	f	f	f	f	f	t	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
108	DRM	12	t	f	f	f	f	f	t	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
109	DRM	13	t	t	t	f	f	f	t	f	t	t	f	2026-05-16 17:21:08	2026-05-16 17:21:08
110	DRM	14	t	t	t	f	f	f	t	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
111	DRM	15	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
112	DRM	16	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
113	operasional	1	t	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
114	operasional	2	t	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
115	operasional	3	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
116	operasional	4	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
117	operasional	5	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
118	operasional	6	t	t	f	f	t	t	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
119	operasional	7	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
120	operasional	8	t	f	f	f	t	t	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
121	operasional	9	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
122	operasional	10	t	f	f	f	t	t	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
123	operasional	11	t	f	f	f	f	f	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
124	operasional	12	t	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
125	operasional	13	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
126	operasional	14	t	f	f	f	t	t	f	f	t	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
127	operasional	15	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
128	operasional	16	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
129	customer	1	t	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
130	customer	2	t	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
131	customer	3	t	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
132	customer	4	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
133	customer	5	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
134	customer	6	t	t	f	f	f	f	f	f	f	t	f	2026-05-16 17:21:08	2026-05-16 17:21:08
135	customer	7	t	t	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
136	customer	8	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
137	customer	9	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
138	customer	10	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
139	customer	11	t	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
140	customer	12	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
141	customer	13	t	f	f	f	f	f	f	f	f	t	f	2026-05-16 17:21:08	2026-05-16 17:21:08
142	customer	14	t	t	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
143	customer	15	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
144	customer	16	f	f	f	f	f	f	f	f	f	f	f	2026-05-16 17:21:08	2026-05-16 17:21:08
\.


--
-- Data for Name: sales_orders; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.sales_orders (id, so_number, customer_id, requester_id, product_id, qty, fulfilled_qty, hold_qty, unit_price, total_price, notes, type, is_scrap, override_scrap_price, scrap_approved, scrap_approved_by, scrap_approved_at, scrap_reject_reason, status, is_locked, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: scrap_settlements; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.scrap_settlements (id, user_id, photo_batteries, photo_transfer, notes, reject_reason, status, approved_by, approved_at, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: sessions; Type: TABLE DATA; Schema: public; Owner: devmajesty
--

COPY public.sessions (id, user_id, ip_address, user_agent, payload, last_activity) FROM stdin;
\.


--
-- Data for Name: status_histories; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.status_histories (id, model_type, model_id, from_status, to_status, changed_by, notes, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: stock_in_items; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.stock_in_items (id, stock_in_id, product_id, inventory_item_id, serial_number, quantity, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: stock_ins; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.stock_ins (id, product_id, qty, received_date, source, document_path, po_number, created_by, photo, notes, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: stock_out_items; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.stock_out_items (id, stock_out_id, inventory_item_id, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: stock_outs; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.stock_outs (id, product_id, type, qty, buyer_id, sold_date, proof_path, invoice_prefix, invoice_start_number, invoice_end_number, created_by, notes, photo, created_at, updated_at, invoice_number_external, do_number, invoice_proof_path) FROM stdin;
\.


--
-- Data for Name: user_areas; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.user_areas (id, user_id, area_id, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: user_menu_permissions; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.user_menu_permissions (id, user_id, menu_id, can_read, can_create, can_update, can_delete, can_approve, can_reject, can_print, can_import, can_export, can_upload, can_edit_locked, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: users; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.users (id, name, username, email, email_verified_at, password, role, is_active, phone, customer_code, area_id, photo_path, remember_token, created_at, updated_at, approval_status) FROM stdin;
1	Developer	developer	dev@majesty.com	\N	$2y$12$TnSXi5UgUAknvnTi/O5./uK50/Jzl4HjFmENpSlr.Phc9o10pYMli	developer	t	\N	\N	1	\N	\N	2026-05-16 17:21:11	2026-05-16 17:21:11	PENDING_DDM
2	Super Admin	superadmin	superadmin@majesty.com	\N	$2y$12$xtZinoPvZYhCgUrZJjCrluGTAW2zBwK/KDIBKUKquzOUI1tUVpQKa	superadmin	t	\N	\N	1	\N	\N	2026-05-16 17:21:12	2026-05-16 17:21:12	PENDING_DDM
3	Edi	edi	edi@majesty.com	\N	$2y$12$L1U.zvuq/yMX1LfV.1WUYuhA8R4Nj3RhoV/golHuGx3e4/6CgkPju	direktur	t	\N	\N	1	\N	\N	2026-05-16 17:21:12	2026-05-16 17:21:12	PENDING_DDM
4	Ana	ana	ana@majesty.com	\N	$2y$12$cameno9DqqOPkynAtknT0O8eB7ZtiLAkfxkyOx8EhqqmnnmnZYI0y	admin_accounting	t	\N	\N	1	\N	\N	2026-05-16 17:21:12	2026-05-16 17:21:12	PENDING_DDM
5	Hendra	hendra	hendra@majesty.com	\N	$2y$12$ZDA5FLbEnJMUHO2qY4wtZOCNt.rTjWvVm7HhWE.jygpXG7BPrgDku	DDM	t	\N	\N	1	\N	\N	2026-05-16 17:21:12	2026-05-16 17:21:12	PENDING_DDM
6	Adel	adel	adel@majesty.com	\N	$2y$12$TKDSVaij581VRHHm2BvjjejnxpBrgjsmDOMpp1..coSfkspTZJ1D.	DRM	t	\N	\N	1	\N	\N	2026-05-16 17:21:12	2026-05-16 17:21:12	PENDING_DDM
7	Indri	indri	indri@majesty.com	\N	$2y$12$G0d5cAT9ynJb4V0a7UTDSeuW72T289wKGqD2rylOypVu7jwa5r9um	DRM	t	\N	\N	2	\N	\N	2026-05-16 17:21:12	2026-05-16 17:21:12	PENDING_DDM
8	Agus	agus	agus@majesty.com	\N	$2y$12$H/a2Y9mtkemrt3s.Uc1sX.nNmildynwiWhXzwLVUAQ/feszvFln3u	warehouse	t	\N	\N	1	\N	\N	2026-05-16 17:21:12	2026-05-16 17:21:12	PENDING_DDM
9	Reka	reka	reka@customer.com	\N	$2y$12$dsz/i81W9MhH8GXY89gHEu.j3WjLfNoAMXkZ3RWffw9bUKu2NHt/6	customer	t	\N	CUST-001	1	\N	\N	2026-05-16 17:21:12	2026-05-16 17:21:12	PENDING_DDM
\.


--
-- Name: areas_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.areas_id_seq', 6, true);


--
-- Name: audit_logs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.audit_logs_id_seq', 9, true);


--
-- Name: claim_goodwill_reviews_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.claim_goodwill_reviews_id_seq', 1, false);


--
-- Name: claim_replacements_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.claim_replacements_id_seq', 1, false);


--
-- Name: claims_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.claims_id_seq', 1, false);


--
-- Name: customer_change_requests_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.customer_change_requests_id_seq', 1, false);


--
-- Name: customer_drm_assignments_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.customer_drm_assignments_id_seq', 1, false);


--
-- Name: customer_monthly_targets_id_seq; Type: SEQUENCE SET; Schema: public; Owner: devmajesty
--

SELECT pg_catalog.setval('public.customer_monthly_targets_id_seq', 1, false);


--
-- Name: customer_profiles_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.customer_profiles_id_seq', 1, false);


--
-- Name: delivery_order_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.delivery_order_items_id_seq', 1, false);


--
-- Name: delivery_orders_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.delivery_orders_id_seq', 1, false);


--
-- Name: failed_jobs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.failed_jobs_id_seq', 1, false);


--
-- Name: inventory_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.inventory_items_id_seq', 1, false);


--
-- Name: jobs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.jobs_id_seq', 1, false);


--
-- Name: market_targets_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.market_targets_id_seq', 1, false);


--
-- Name: menus_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.menus_id_seq', 16, true);


--
-- Name: migrations_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.migrations_id_seq', 70, true);


--
-- Name: personal_access_tokens_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.personal_access_tokens_id_seq', 3, true);


--
-- Name: products_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.products_id_seq', 1, false);


--
-- Name: purchase_orders_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.purchase_orders_id_seq', 1, false);


--
-- Name: return_orders_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.return_orders_id_seq', 1, false);


--
-- Name: role_menu_permissions_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.role_menu_permissions_id_seq', 144, true);


--
-- Name: sales_orders_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.sales_orders_id_seq', 1, false);


--
-- Name: scrap_settlements_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.scrap_settlements_id_seq', 1, false);


--
-- Name: status_histories_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.status_histories_id_seq', 1, false);


--
-- Name: stock_in_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.stock_in_items_id_seq', 1, false);


--
-- Name: stock_ins_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.stock_ins_id_seq', 1, false);


--
-- Name: stock_out_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.stock_out_items_id_seq', 1, false);


--
-- Name: stock_outs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.stock_outs_id_seq', 1, false);


--
-- Name: user_areas_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.user_areas_id_seq', 1, false);


--
-- Name: user_menu_permissions_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.user_menu_permissions_id_seq', 1, false);


--
-- Name: users_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.users_id_seq', 9, true);


--
-- Name: areas areas_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.areas
    ADD CONSTRAINT areas_pkey PRIMARY KEY (id);


--
-- Name: audit_logs audit_logs_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.audit_logs
    ADD CONSTRAINT audit_logs_pkey PRIMARY KEY (id);


--
-- Name: cache_locks cache_locks_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.cache_locks
    ADD CONSTRAINT cache_locks_pkey PRIMARY KEY (key);


--
-- Name: cache cache_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.cache
    ADD CONSTRAINT cache_pkey PRIMARY KEY (key);


--
-- Name: claim_goodwill_reviews claim_goodwill_reviews_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.claim_goodwill_reviews
    ADD CONSTRAINT claim_goodwill_reviews_pkey PRIMARY KEY (id);


--
-- Name: claim_replacements claim_replacements_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.claim_replacements
    ADD CONSTRAINT claim_replacements_pkey PRIMARY KEY (id);


--
-- Name: claims claims_claim_number_unique; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.claims
    ADD CONSTRAINT claims_claim_number_unique UNIQUE (claim_number);


--
-- Name: claims claims_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.claims
    ADD CONSTRAINT claims_pkey PRIMARY KEY (id);


--
-- Name: customer_change_requests customer_change_requests_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.customer_change_requests
    ADD CONSTRAINT customer_change_requests_pkey PRIMARY KEY (id);


--
-- Name: customer_drm_assignments customer_drm_assignments_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.customer_drm_assignments
    ADD CONSTRAINT customer_drm_assignments_pkey PRIMARY KEY (id);


--
-- Name: customer_monthly_targets customer_monthly_targets_customer_id_year_unique; Type: CONSTRAINT; Schema: public; Owner: devmajesty
--

ALTER TABLE ONLY public.customer_monthly_targets
    ADD CONSTRAINT customer_monthly_targets_customer_id_year_unique UNIQUE (customer_id, year);


--
-- Name: customer_monthly_targets customer_monthly_targets_pkey; Type: CONSTRAINT; Schema: public; Owner: devmajesty
--

ALTER TABLE ONLY public.customer_monthly_targets
    ADD CONSTRAINT customer_monthly_targets_pkey PRIMARY KEY (id);


--
-- Name: customer_profiles customer_profiles_customer_code_unique; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.customer_profiles
    ADD CONSTRAINT customer_profiles_customer_code_unique UNIQUE (customer_code);


--
-- Name: customer_profiles customer_profiles_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.customer_profiles
    ADD CONSTRAINT customer_profiles_pkey PRIMARY KEY (id);


--
-- Name: delivery_order_items delivery_order_items_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.delivery_order_items
    ADD CONSTRAINT delivery_order_items_pkey PRIMARY KEY (id);


--
-- Name: delivery_orders delivery_orders_do_number_unique; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.delivery_orders
    ADD CONSTRAINT delivery_orders_do_number_unique UNIQUE (do_number);


--
-- Name: delivery_orders delivery_orders_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.delivery_orders
    ADD CONSTRAINT delivery_orders_pkey PRIMARY KEY (id);


--
-- Name: failed_jobs failed_jobs_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.failed_jobs
    ADD CONSTRAINT failed_jobs_pkey PRIMARY KEY (id);


--
-- Name: failed_jobs failed_jobs_uuid_unique; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.failed_jobs
    ADD CONSTRAINT failed_jobs_uuid_unique UNIQUE (uuid);


--
-- Name: inventory_items inventory_items_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.inventory_items
    ADD CONSTRAINT inventory_items_pkey PRIMARY KEY (id);


--
-- Name: job_batches job_batches_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.job_batches
    ADD CONSTRAINT job_batches_pkey PRIMARY KEY (id);


--
-- Name: jobs jobs_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.jobs
    ADD CONSTRAINT jobs_pkey PRIMARY KEY (id);


--
-- Name: market_targets market_targets_drm_id_period_unique; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.market_targets
    ADD CONSTRAINT market_targets_drm_id_period_unique UNIQUE (drm_id, period);


--
-- Name: market_targets market_targets_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.market_targets
    ADD CONSTRAINT market_targets_pkey PRIMARY KEY (id);


--
-- Name: menus menus_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.menus
    ADD CONSTRAINT menus_pkey PRIMARY KEY (id);


--
-- Name: migrations migrations_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.migrations
    ADD CONSTRAINT migrations_pkey PRIMARY KEY (id);


--
-- Name: notifications notifications_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.notifications
    ADD CONSTRAINT notifications_pkey PRIMARY KEY (id);


--
-- Name: personal_access_tokens personal_access_tokens_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.personal_access_tokens
    ADD CONSTRAINT personal_access_tokens_pkey PRIMARY KEY (id);


--
-- Name: personal_access_tokens personal_access_tokens_token_unique; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.personal_access_tokens
    ADD CONSTRAINT personal_access_tokens_token_unique UNIQUE (token);


--
-- Name: products products_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.products
    ADD CONSTRAINT products_pkey PRIMARY KEY (id);


--
-- Name: products products_sn_code_unique; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.products
    ADD CONSTRAINT products_sn_code_unique UNIQUE (sn_code);


--
-- Name: purchase_orders purchase_orders_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.purchase_orders
    ADD CONSTRAINT purchase_orders_pkey PRIMARY KEY (id);


--
-- Name: return_orders return_orders_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.return_orders
    ADD CONSTRAINT return_orders_pkey PRIMARY KEY (id);


--
-- Name: return_orders return_orders_return_number_unique; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.return_orders
    ADD CONSTRAINT return_orders_return_number_unique UNIQUE (return_number);


--
-- Name: role_menu_permissions role_menu_permissions_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.role_menu_permissions
    ADD CONSTRAINT role_menu_permissions_pkey PRIMARY KEY (id);


--
-- Name: role_menu_permissions role_menu_permissions_role_menu_id_unique; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.role_menu_permissions
    ADD CONSTRAINT role_menu_permissions_role_menu_id_unique UNIQUE (role, menu_id);


--
-- Name: sales_orders sales_orders_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.sales_orders
    ADD CONSTRAINT sales_orders_pkey PRIMARY KEY (id);


--
-- Name: scrap_settlements scrap_settlements_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.scrap_settlements
    ADD CONSTRAINT scrap_settlements_pkey PRIMARY KEY (id);


--
-- Name: sessions sessions_pkey; Type: CONSTRAINT; Schema: public; Owner: devmajesty
--

ALTER TABLE ONLY public.sessions
    ADD CONSTRAINT sessions_pkey PRIMARY KEY (id);


--
-- Name: status_histories status_histories_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.status_histories
    ADD CONSTRAINT status_histories_pkey PRIMARY KEY (id);


--
-- Name: stock_in_items stock_in_items_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.stock_in_items
    ADD CONSTRAINT stock_in_items_pkey PRIMARY KEY (id);


--
-- Name: stock_ins stock_ins_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.stock_ins
    ADD CONSTRAINT stock_ins_pkey PRIMARY KEY (id);


--
-- Name: stock_out_items stock_out_items_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.stock_out_items
    ADD CONSTRAINT stock_out_items_pkey PRIMARY KEY (id);


--
-- Name: stock_outs stock_outs_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.stock_outs
    ADD CONSTRAINT stock_outs_pkey PRIMARY KEY (id);


--
-- Name: user_areas user_areas_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.user_areas
    ADD CONSTRAINT user_areas_pkey PRIMARY KEY (id);


--
-- Name: user_areas user_areas_user_id_area_id_unique; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.user_areas
    ADD CONSTRAINT user_areas_user_id_area_id_unique UNIQUE (user_id, area_id);


--
-- Name: user_menu_permissions user_menu_permissions_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.user_menu_permissions
    ADD CONSTRAINT user_menu_permissions_pkey PRIMARY KEY (id);


--
-- Name: user_menu_permissions user_menu_permissions_user_id_menu_id_unique; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.user_menu_permissions
    ADD CONSTRAINT user_menu_permissions_user_id_menu_id_unique UNIQUE (user_id, menu_id);


--
-- Name: users users_customer_code_unique; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_customer_code_unique UNIQUE (customer_code);


--
-- Name: users users_email_unique; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_email_unique UNIQUE (email);


--
-- Name: users users_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);


--
-- Name: users users_username_unique; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_username_unique UNIQUE (username);


--
-- Name: inventory_items_reserved_for_do_id_index; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX inventory_items_reserved_for_do_id_index ON public.inventory_items USING btree (reserved_for_do_id);


--
-- Name: jobs_queue_index; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX jobs_queue_index ON public.jobs USING btree (queue);


--
-- Name: personal_access_tokens_tokenable_type_tokenable_id_index; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX personal_access_tokens_tokenable_type_tokenable_id_index ON public.personal_access_tokens USING btree (tokenable_type, tokenable_id);


--
-- Name: sessions_last_activity_index; Type: INDEX; Schema: public; Owner: devmajesty
--

CREATE INDEX sessions_last_activity_index ON public.sessions USING btree (last_activity);


--
-- Name: sessions_user_id_index; Type: INDEX; Schema: public; Owner: devmajesty
--

CREATE INDEX sessions_user_id_index ON public.sessions USING btree (user_id);


--
-- Name: status_histories_model_type_model_id_index; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX status_histories_model_type_model_id_index ON public.status_histories USING btree (model_type, model_id);


--
-- Name: audit_logs audit_logs_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.audit_logs
    ADD CONSTRAINT audit_logs_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: claim_goodwill_reviews claim_goodwill_reviews_claim_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.claim_goodwill_reviews
    ADD CONSTRAINT claim_goodwill_reviews_claim_id_foreign FOREIGN KEY (claim_id) REFERENCES public.claims(id) ON DELETE CASCADE;


--
-- Name: claim_goodwill_reviews claim_goodwill_reviews_reviewed_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.claim_goodwill_reviews
    ADD CONSTRAINT claim_goodwill_reviews_reviewed_by_foreign FOREIGN KEY (reviewed_by) REFERENCES public.users(id);


--
-- Name: claim_replacements claim_replacements_claim_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.claim_replacements
    ADD CONSTRAINT claim_replacements_claim_id_foreign FOREIGN KEY (claim_id) REFERENCES public.claims(id) ON DELETE CASCADE;


--
-- Name: claim_replacements claim_replacements_new_inventory_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.claim_replacements
    ADD CONSTRAINT claim_replacements_new_inventory_item_id_foreign FOREIGN KEY (new_inventory_item_id) REFERENCES public.inventory_items(id) ON DELETE SET NULL;


--
-- Name: claim_replacements claim_replacements_old_inventory_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.claim_replacements
    ADD CONSTRAINT claim_replacements_old_inventory_item_id_foreign FOREIGN KEY (old_inventory_item_id) REFERENCES public.inventory_items(id);


--
-- Name: claim_replacements claim_replacements_processed_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.claim_replacements
    ADD CONSTRAINT claim_replacements_processed_by_foreign FOREIGN KEY (processed_by) REFERENCES public.users(id);


--
-- Name: claims claims_claimant_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.claims
    ADD CONSTRAINT claims_claimant_id_foreign FOREIGN KEY (claimant_id) REFERENCES public.users(id);


--
-- Name: claims claims_director_reviewed_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.claims
    ADD CONSTRAINT claims_director_reviewed_by_foreign FOREIGN KEY (director_reviewed_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: claims claims_inventory_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.claims
    ADD CONSTRAINT claims_inventory_item_id_foreign FOREIGN KEY (inventory_item_id) REFERENCES public.inventory_items(id);


--
-- Name: claims claims_manager_reviewed_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.claims
    ADD CONSTRAINT claims_manager_reviewed_by_foreign FOREIGN KEY (manager_reviewed_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: claims claims_product_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.claims
    ADD CONSTRAINT claims_product_id_foreign FOREIGN KEY (product_id) REFERENCES public.products(id);


--
-- Name: claims claims_replacement_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.claims
    ADD CONSTRAINT claims_replacement_item_id_foreign FOREIGN KEY (replacement_item_id) REFERENCES public.inventory_items(id) ON DELETE SET NULL;


--
-- Name: claims claims_reviewed_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.claims
    ADD CONSTRAINT claims_reviewed_by_foreign FOREIGN KEY (reviewed_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: customer_change_requests customer_change_requests_customer_profile_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.customer_change_requests
    ADD CONSTRAINT customer_change_requests_customer_profile_id_foreign FOREIGN KEY (customer_profile_id) REFERENCES public.customer_profiles(id) ON DELETE CASCADE;


--
-- Name: customer_change_requests customer_change_requests_requested_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.customer_change_requests
    ADD CONSTRAINT customer_change_requests_requested_by_foreign FOREIGN KEY (requested_by) REFERENCES public.users(id);


--
-- Name: customer_change_requests customer_change_requests_reviewed_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.customer_change_requests
    ADD CONSTRAINT customer_change_requests_reviewed_by_foreign FOREIGN KEY (reviewed_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: customer_drm_assignments customer_drm_assignments_assigned_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.customer_drm_assignments
    ADD CONSTRAINT customer_drm_assignments_assigned_by_foreign FOREIGN KEY (assigned_by) REFERENCES public.users(id);


--
-- Name: customer_drm_assignments customer_drm_assignments_customer_profile_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.customer_drm_assignments
    ADD CONSTRAINT customer_drm_assignments_customer_profile_id_foreign FOREIGN KEY (customer_profile_id) REFERENCES public.customer_profiles(id) ON DELETE CASCADE;


--
-- Name: customer_drm_assignments customer_drm_assignments_drm_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.customer_drm_assignments
    ADD CONSTRAINT customer_drm_assignments_drm_id_foreign FOREIGN KEY (drm_id) REFERENCES public.users(id);


--
-- Name: customer_monthly_targets customer_monthly_targets_customer_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: devmajesty
--

ALTER TABLE ONLY public.customer_monthly_targets
    ADD CONSTRAINT customer_monthly_targets_customer_id_foreign FOREIGN KEY (customer_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: customer_profiles customer_profiles_approved_by_accounting_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.customer_profiles
    ADD CONSTRAINT customer_profiles_approved_by_accounting_id_foreign FOREIGN KEY (approved_by_accounting_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: customer_profiles customer_profiles_approved_by_director_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.customer_profiles
    ADD CONSTRAINT customer_profiles_approved_by_director_id_foreign FOREIGN KEY (approved_by_director_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: customer_profiles customer_profiles_approved_by_manager_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.customer_profiles
    ADD CONSTRAINT customer_profiles_approved_by_manager_id_foreign FOREIGN KEY (approved_by_manager_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: customer_profiles customer_profiles_approved_by_operasional_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.customer_profiles
    ADD CONSTRAINT customer_profiles_approved_by_operasional_id_foreign FOREIGN KEY (approved_by_operasional_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: customer_profiles customer_profiles_drm_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.customer_profiles
    ADD CONSTRAINT customer_profiles_drm_id_foreign FOREIGN KEY (drm_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: customer_profiles customer_profiles_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.customer_profiles
    ADD CONSTRAINT customer_profiles_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id);


--
-- Name: delivery_order_items delivery_order_items_delivery_order_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.delivery_order_items
    ADD CONSTRAINT delivery_order_items_delivery_order_id_foreign FOREIGN KEY (delivery_order_id) REFERENCES public.delivery_orders(id) ON DELETE CASCADE;


--
-- Name: delivery_order_items delivery_order_items_inventory_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.delivery_order_items
    ADD CONSTRAINT delivery_order_items_inventory_item_id_foreign FOREIGN KEY (inventory_item_id) REFERENCES public.inventory_items(id);


--
-- Name: delivery_orders delivery_orders_approved_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.delivery_orders
    ADD CONSTRAINT delivery_orders_approved_by_foreign FOREIGN KEY (approved_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: delivery_orders delivery_orders_assigned_warehouse_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.delivery_orders
    ADD CONSTRAINT delivery_orders_assigned_warehouse_id_foreign FOREIGN KEY (assigned_warehouse_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: delivery_orders delivery_orders_customer_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.delivery_orders
    ADD CONSTRAINT delivery_orders_customer_id_foreign FOREIGN KEY (customer_id) REFERENCES public.users(id);


--
-- Name: delivery_orders delivery_orders_sales_order_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.delivery_orders
    ADD CONSTRAINT delivery_orders_sales_order_id_foreign FOREIGN KEY (sales_order_id) REFERENCES public.sales_orders(id) ON DELETE CASCADE;


--
-- Name: inventory_items inventory_items_buyer_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.inventory_items
    ADD CONSTRAINT inventory_items_buyer_id_foreign FOREIGN KEY (buyer_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: inventory_items inventory_items_product_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.inventory_items
    ADD CONSTRAINT inventory_items_product_id_foreign FOREIGN KEY (product_id) REFERENCES public.products(id);


--
-- Name: inventory_items inventory_items_replacement_for_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.inventory_items
    ADD CONSTRAINT inventory_items_replacement_for_item_id_foreign FOREIGN KEY (replacement_for_item_id) REFERENCES public.inventory_items(id) ON DELETE SET NULL;


--
-- Name: inventory_items inventory_items_stock_in_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.inventory_items
    ADD CONSTRAINT inventory_items_stock_in_id_foreign FOREIGN KEY (stock_in_id) REFERENCES public.stock_ins(id) ON DELETE SET NULL;


--
-- Name: market_targets market_targets_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.market_targets
    ADD CONSTRAINT market_targets_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: market_targets market_targets_drm_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.market_targets
    ADD CONSTRAINT market_targets_drm_id_foreign FOREIGN KEY (drm_id) REFERENCES public.users(id);


--
-- Name: notifications notifications_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.notifications
    ADD CONSTRAINT notifications_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: purchase_orders purchase_orders_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.purchase_orders
    ADD CONSTRAINT purchase_orders_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: purchase_orders purchase_orders_product_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.purchase_orders
    ADD CONSTRAINT purchase_orders_product_id_foreign FOREIGN KEY (product_id) REFERENCES public.products(id);


--
-- Name: return_orders return_orders_director_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.return_orders
    ADD CONSTRAINT return_orders_director_id_foreign FOREIGN KEY (director_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: return_orders return_orders_distributor_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.return_orders
    ADD CONSTRAINT return_orders_distributor_id_foreign FOREIGN KEY (distributor_id) REFERENCES public.users(id);


--
-- Name: return_orders return_orders_operasional_reviewed_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.return_orders
    ADD CONSTRAINT return_orders_operasional_reviewed_by_foreign FOREIGN KEY (operasional_reviewed_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: return_orders return_orders_product_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.return_orders
    ADD CONSTRAINT return_orders_product_id_foreign FOREIGN KEY (product_id) REFERENCES public.products(id);


--
-- Name: return_orders return_orders_stock_in_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.return_orders
    ADD CONSTRAINT return_orders_stock_in_id_foreign FOREIGN KEY (stock_in_id) REFERENCES public.stock_ins(id) ON DELETE SET NULL;


--
-- Name: role_menu_permissions role_menu_permissions_menu_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.role_menu_permissions
    ADD CONSTRAINT role_menu_permissions_menu_id_foreign FOREIGN KEY (menu_id) REFERENCES public.menus(id) ON DELETE CASCADE;


--
-- Name: sales_orders sales_orders_customer_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.sales_orders
    ADD CONSTRAINT sales_orders_customer_id_foreign FOREIGN KEY (customer_id) REFERENCES public.users(id);


--
-- Name: sales_orders sales_orders_product_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.sales_orders
    ADD CONSTRAINT sales_orders_product_id_foreign FOREIGN KEY (product_id) REFERENCES public.products(id);


--
-- Name: sales_orders sales_orders_requester_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.sales_orders
    ADD CONSTRAINT sales_orders_requester_id_foreign FOREIGN KEY (requester_id) REFERENCES public.users(id);


--
-- Name: sales_orders sales_orders_scrap_approved_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.sales_orders
    ADD CONSTRAINT sales_orders_scrap_approved_by_foreign FOREIGN KEY (scrap_approved_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: scrap_settlements scrap_settlements_approved_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.scrap_settlements
    ADD CONSTRAINT scrap_settlements_approved_by_foreign FOREIGN KEY (approved_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: scrap_settlements scrap_settlements_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.scrap_settlements
    ADD CONSTRAINT scrap_settlements_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id);


--
-- Name: status_histories status_histories_changed_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.status_histories
    ADD CONSTRAINT status_histories_changed_by_foreign FOREIGN KEY (changed_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: stock_in_items stock_in_items_inventory_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.stock_in_items
    ADD CONSTRAINT stock_in_items_inventory_item_id_foreign FOREIGN KEY (inventory_item_id) REFERENCES public.inventory_items(id) ON DELETE SET NULL;


--
-- Name: stock_in_items stock_in_items_product_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.stock_in_items
    ADD CONSTRAINT stock_in_items_product_id_foreign FOREIGN KEY (product_id) REFERENCES public.products(id);


--
-- Name: stock_in_items stock_in_items_stock_in_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.stock_in_items
    ADD CONSTRAINT stock_in_items_stock_in_id_foreign FOREIGN KEY (stock_in_id) REFERENCES public.stock_ins(id) ON DELETE CASCADE;


--
-- Name: stock_ins stock_ins_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.stock_ins
    ADD CONSTRAINT stock_ins_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: stock_ins stock_ins_product_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.stock_ins
    ADD CONSTRAINT stock_ins_product_id_foreign FOREIGN KEY (product_id) REFERENCES public.products(id);


--
-- Name: stock_out_items stock_out_items_inventory_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.stock_out_items
    ADD CONSTRAINT stock_out_items_inventory_item_id_foreign FOREIGN KEY (inventory_item_id) REFERENCES public.inventory_items(id);


--
-- Name: stock_out_items stock_out_items_stock_out_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.stock_out_items
    ADD CONSTRAINT stock_out_items_stock_out_id_foreign FOREIGN KEY (stock_out_id) REFERENCES public.stock_outs(id) ON DELETE CASCADE;


--
-- Name: stock_outs stock_outs_buyer_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.stock_outs
    ADD CONSTRAINT stock_outs_buyer_id_foreign FOREIGN KEY (buyer_id) REFERENCES public.users(id);


--
-- Name: stock_outs stock_outs_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.stock_outs
    ADD CONSTRAINT stock_outs_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: stock_outs stock_outs_product_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.stock_outs
    ADD CONSTRAINT stock_outs_product_id_foreign FOREIGN KEY (product_id) REFERENCES public.products(id);


--
-- Name: user_areas user_areas_area_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.user_areas
    ADD CONSTRAINT user_areas_area_id_foreign FOREIGN KEY (area_id) REFERENCES public.areas(id) ON DELETE CASCADE;


--
-- Name: user_areas user_areas_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.user_areas
    ADD CONSTRAINT user_areas_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: user_menu_permissions user_menu_permissions_menu_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.user_menu_permissions
    ADD CONSTRAINT user_menu_permissions_menu_id_foreign FOREIGN KEY (menu_id) REFERENCES public.menus(id) ON DELETE CASCADE;


--
-- Name: user_menu_permissions user_menu_permissions_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.user_menu_permissions
    ADD CONSTRAINT user_menu_permissions_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- PostgreSQL database dump complete
--

\unrestrict sK8IFzl5gARTr5aFeZcDoCM7wRcarxZpt9PYUqV34PYrl2xIotCXiSpCg1tLdPF

