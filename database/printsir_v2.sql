CREATE DATABASE printsir_v2 CHARACTER SET utf8mb4;
USE printsir_v2;

CREATE TABLE users (
    userId VARCHAR(50) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('customer', 'admin', 'designer') NOT NULL,
    createdAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE products (
    productId VARCHAR(50) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    basePrice DECIMAL(12,2) NOT NULL,
    isAvailable BOOLEAN NOT NULL DEFAULT TRUE,
    createdAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE orders (
    orderId VARCHAR(50) PRIMARY KEY,
    customerId VARCHAR(50) NOT NULL,
    totalPrice DECIMAL(12,2) NOT NULL DEFAULT 0,

    orderStatus ENUM(
        'new',
        'file_validation',
        'waiting_price_confirmation',
        'waiting_payment',
        'payment_verification',
        'waiting_assignment',
        'designing',
        'waiting_customer_review',
        'revision',
        'completed',
        'cancelled'
    ) NOT NULL DEFAULT 'new',

    estimatedCompletion DATETIME,
    createdAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_orders_customer
        FOREIGN KEY (customerId)
        REFERENCES users(userId)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

CREATE TABLE order_items (
    orderItemId VARCHAR(50) PRIMARY KEY,
    orderId VARCHAR(50) NOT NULL,
    productId VARCHAR(50) NOT NULL,

    quantity INT NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,

    CONSTRAINT fk_order_items_order
        FOREIGN KEY (orderId)
        REFERENCES orders(orderId)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_order_items_product
        FOREIGN KEY (productId)
        REFERENCES products(productId)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

CREATE TABLE design_briefs (
    briefId VARCHAR(50) PRIMARY KEY,
    orderId VARCHAR(50) NOT NULL UNIQUE,
    description TEXT NOT NULL,
    referenceURL TEXT,
    notes TEXT,

    createdAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_briefs_order
        FOREIGN KEY (orderId)
        REFERENCES orders(orderId)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);

CREATE TABLE design_files (
    fileId VARCHAR(50) PRIMARY KEY,
    orderId VARCHAR(50) NOT NULL,
    uploadedBy VARCHAR(50) NOT NULL,

    fileName VARCHAR(255) NOT NULL,
    fileURL TEXT NOT NULL,

    validationStatus ENUM(
        'pending',
        'valid',
        'invalid'
    ) NOT NULL DEFAULT 'pending',

    validatedBy VARCHAR(50),
    validationNotes TEXT,

    uploadedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    validatedAt DATETIME,

    CONSTRAINT fk_files_order
        FOREIGN KEY (orderId)
        REFERENCES orders(orderId)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_files_uploader
        FOREIGN KEY (uploadedBy)
        REFERENCES users(userId)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_files_validator
        FOREIGN KEY (validatedBy)
        REFERENCES users(userId)
        ON UPDATE CASCADE
        ON DELETE SET NULL
);

CREATE TABLE payments (
    paymentId VARCHAR(50) PRIMARY KEY,
    orderId VARCHAR(50) NOT NULL,

    paymentMethod ENUM(
        'bank_transfer',
        'e_wallet',
        'cash'
    ) NOT NULL,

    amount DECIMAL(12,2) NOT NULL,

    paymentStatus ENUM(
        'pending',
        'verified',
        'rejected',
        'cancelled'
    ) NOT NULL DEFAULT 'pending',

    proofURL TEXT,
    verifiedBy VARCHAR(50),
    verificationNotes TEXT,

    paidAt DATETIME,
    verifiedAt DATETIME,

    createdAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_payments_order
        FOREIGN KEY (orderId)
        REFERENCES orders(orderId)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_payments_verifier
        FOREIGN KEY (verifiedBy)
        REFERENCES users(userId)
        ON UPDATE CASCADE
        ON DELETE SET NULL
);

CREATE TABLE designer_assignments (
    assignmentId VARCHAR(50) PRIMARY KEY,
    orderId VARCHAR(50) NOT NULL,
    designerId VARCHAR(50) NOT NULL,
    assignedBy VARCHAR(50) NOT NULL,

    assignmentStatus ENUM(
        'assigned',
        'in_progress',
        'completed',
        'cancelled'
    ) NOT NULL DEFAULT 'assigned',

    assignedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    startedAt DATETIME,
    completedAt DATETIME,

    CONSTRAINT fk_assignments_order
        FOREIGN KEY (orderId)
        REFERENCES orders(orderId)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_assignments_designer
        FOREIGN KEY (designerId)
        REFERENCES users(userId)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_assignments_admin
        FOREIGN KEY (assignedBy)
        REFERENCES users(userId)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

CREATE TABLE design_deliverables (
    deliverableId VARCHAR(50) PRIMARY KEY,
    orderId VARCHAR(50) NOT NULL,
    designerId VARCHAR(50) NOT NULL,

    versionNumber INT NOT NULL,
    fileName VARCHAR(255) NOT NULL,
    fileURL TEXT NOT NULL,
    notes TEXT,

    uploadedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT uq_deliverable_version
        UNIQUE (orderId, versionNumber),

    CONSTRAINT fk_deliverables_order
        FOREIGN KEY (orderId)
        REFERENCES orders(orderId)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_deliverables_designer
        FOREIGN KEY (designerId)
        REFERENCES users(userId)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

CREATE TABLE design_reviews (
    reviewId VARCHAR(50) PRIMARY KEY,
    deliverableId VARCHAR(50) NOT NULL,
    customerId VARCHAR(50) NOT NULL,

    reviewAction ENUM(
        'approved',
        'revision'
    ) NOT NULL,

    comments TEXT,
    reviewedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_reviews_deliverable
        FOREIGN KEY (deliverableId)
        REFERENCES design_deliverables(deliverableId)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_reviews_customer
        FOREIGN KEY (customerId)
        REFERENCES users(userId)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

CREATE TABLE discussions (
    discussionId VARCHAR(50) PRIMARY KEY,
    orderId VARCHAR(50) NOT NULL UNIQUE,

    createdAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_discussions_order
        FOREIGN KEY (orderId)
        REFERENCES orders(orderId)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);

CREATE TABLE discussion_messages (
    messageId VARCHAR(50) PRIMARY KEY,
    discussionId VARCHAR(50) NOT NULL,
    senderId VARCHAR(50) NOT NULL,

    message TEXT NOT NULL,
    attachmentURL TEXT,

    sentAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_messages_discussion
        FOREIGN KEY (discussionId)
        REFERENCES discussions(discussionId)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_messages_sender
        FOREIGN KEY (senderId)
        REFERENCES users(userId)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

CREATE TABLE order_status_history (
    historyId VARCHAR(50) PRIMARY KEY,
    orderId VARCHAR(50) NOT NULL,
    changedBy VARCHAR(50) NOT NULL,

    previousStatus VARCHAR(50),
    newStatus VARCHAR(50) NOT NULL,
    notes TEXT,

    changedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_status_history_order
        FOREIGN KEY (orderId)
        REFERENCES orders(orderId)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_status_history_user
        FOREIGN KEY (changedBy)
        REFERENCES users(userId)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);
-- MySQL 8.0.16+ / InnoDB. Run ONCE on a backed-up clone of the original 13 tables.
-- Select the target database first. Stop on first error. DDL commits implicitly.
-- Keep the application offline. See PANDUAN-PrintSir-v2.md.
SELECT DATABASE() AS targetSchema;
CREATE TABLE printsir_v2_install (
  versionNo INT PRIMARY KEY, startedAt DATETIME DEFAULT CURRENT_TIMESTAMP, completedAt DATETIME
);
INSERT INTO printsir_v2_install(versionNo) VALUES (2);

ALTER TABLE users ADD phone VARCHAR(32), ADD isActive BOOLEAN NOT NULL DEFAULT TRUE;
ALTER TABLE products ADD category VARCHAR(100), ADD unit VARCHAR(50), ADD imageURL TEXT,
  ADD designFee DECIMAL(12,2), ADD needsCustomQuote BOOLEAN NOT NULL DEFAULT FALSE,
  ADD CONSTRAINT ck_design_fee CHECK (designFee IS NULL OR designFee >= 0);
CREATE TABLE product_options (
  optionId VARCHAR(50) PRIMARY KEY, productId VARCHAR(50) NOT NULL,
  optionGroup VARCHAR(80) NOT NULL, label VARCHAR(150) NOT NULL,
  extraPrice DECIMAL(12,2) NOT NULL DEFAULT 0, isActive BOOLEAN NOT NULL DEFAULT TRUE,
  UNIQUE(productId,optionGroup,label), FOREIGN KEY(productId) REFERENCES products(productId)
);
ALTER TABLE order_items ADD specs JSON;
CREATE TABLE store_settings (
  settingKey VARCHAR(100) PRIMARY KEY, settingValue JSON NOT NULL,
  updatedBy VARCHAR(50), updatedAt DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY(updatedBy) REFERENCES users(userId)
);

-- Preserve every old status. New UI writes only the 14 canonical states in the guide.
ALTER TABLE orders MODIFY orderStatus ENUM(
  'new','file_validation','waiting_price_confirmation','waiting_payment','payment_verification',
  'waiting_assignment','designing','waiting_customer_review','revision','completed','cancelled',
  'needs_reupload','payment_rejected','admin_design_review','ready_for_production',
  'in_production','ready_for_pickup') NOT NULL DEFAULT 'new',
  ADD orderCode VARCHAR(50) UNIQUE, ADD designService ENUM('self','assisted'),
  ADD designEta DATETIME, ADD revisionQuota TINYINT NOT NULL DEFAULT 3,
  ADD CONSTRAINT ck_quota_three CHECK(revisionQuota=3),
  ADD UNIQUE KEY uq_order_owner(orderId,customerId),
  ADD INDEX ix_order_queue(orderStatus,updatedAt),
  ADD INDEX ix_customer_orders(customerId,createdAt);
ALTER TABLE order_status_history MODIFY changedBy VARCHAR(50) NULL,
  ADD INDEX ix_timeline(orderId,changedAt,historyId);
CREATE TABLE price_quotes (
  quoteId VARCHAR(50) PRIMARY KEY, orderId VARCHAR(50) NOT NULL,
  preparedBy VARCHAR(50) NOT NULL, kind ENUM('standard','custom') NOT NULL,
  printCost DECIMAL(12,2) NOT NULL, designCost DECIMAL(12,2) NOT NULL DEFAULT 0,
  optionCost DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) GENERATED ALWAYS AS (printCost+designCost+optionCost) STORED,
  notes TEXT, decision ENUM('pending','accepted','rejected') NOT NULL DEFAULT 'pending',
  decisionNote TEXT, decidedAt DATETIME, createdAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  paymentDueAt DATETIME GENERATED ALWAYS AS
    (IF(decision='accepted',DATE_ADD(decidedAt,INTERVAL 24 HOUR),NULL)) STORED,
  UNIQUE(quoteId,orderId), FOREIGN KEY(orderId) REFERENCES orders(orderId),
  FOREIGN KEY(preparedBy) REFERENCES users(userId),
  CHECK(printCost>=0 AND designCost>=0 AND optionCost>=0),
  CHECK(kind='custom' OR decision<>'rejected'),
  CHECK((decision='pending')=(decidedAt IS NULL))
);
CREATE TABLE policy_acceptances (
  quoteId VARCHAR(50) PRIMARY KEY, orderId VARCHAR(50) NOT NULL, customerId VARCHAR(50) NOT NULL,
  policyText TEXT NOT NULL, revisionQuota TINYINT NOT NULL DEFAULT 3 CHECK(revisionQuota=3),
  acceptedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, UNIQUE(quoteId,orderId),
  FOREIGN KEY(quoteId,orderId) REFERENCES price_quotes(quoteId,orderId),
  FOREIGN KEY(orderId,customerId) REFERENCES orders(orderId,customerId)
);
ALTER TABLE payments ADD quoteId VARCHAR(50), ADD proofUploadedAt DATETIME,
  ADD FOREIGN KEY(quoteId,orderId) REFERENCES policy_acceptances(quoteId,orderId),
  ADD INDEX ix_payment_queue(paymentStatus,createdAt);
CREATE TABLE cancellations (
  orderId VARCHAR(50) PRIMARY KEY, recordedBy VARCHAR(50) NOT NULL, reason TEXT,
  previousStatus VARCHAR(50) NOT NULL, cancelledAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(orderId) REFERENCES orders(orderId), FOREIGN KEY(recordedBy) REFERENCES users(userId)
);
CREATE TABLE refunds (
  refundId VARCHAR(50) PRIMARY KEY, orderId VARCHAR(50) NOT NULL,
  amount DECIMAL(12,2) NOT NULL CHECK(amount>0), processedBy VARCHAR(50) NOT NULL,
  transferredAt DATETIME NOT NULL, referenceNo VARCHAR(100), notes TEXT,
  FOREIGN KEY(orderId) REFERENCES cancellations(orderId), FOREIGN KEY(processedBy) REFERENCES users(userId)
);

ALTER TABLE designer_assignments ADD instructions TEXT, ADD INDEX ix_tasks(designerId,assignmentStatus);
CREATE TABLE design_eta_history (
  etaId VARCHAR(50) PRIMARY KEY, assignmentId VARCHAR(50) NOT NULL, designEta DATETIME NOT NULL,
  changedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(assignmentId) REFERENCES designer_assignments(assignmentId)
);
-- fileURL remains unchanged for v1 rows. Never guess which legacy file is the master.
ALTER TABLE design_deliverables MODIFY fileURL TEXT NULL,
  ADD previewURL TEXT, ADD masterURL TEXT,
  ADD UNIQUE KEY uq_order_version(orderId,deliverableId),
  ADD CHECK((previewURL IS NOT NULL AND masterURL IS NOT NULL) OR
            (fileURL IS NOT NULL AND previewURL IS NULL AND masterURL IS NULL));
CREATE TABLE admin_design_reviews (
  deliverableId VARCHAR(50) PRIMARY KEY, adminId VARCHAR(50) NOT NULL,
  decision ENUM('passed','returned') NOT NULL, notes TEXT,
  reviewedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CHECK(decision='passed' OR (notes IS NOT NULL AND CHAR_LENGTH(TRIM(notes))>0)),
  FOREIGN KEY(deliverableId) REFERENCES design_deliverables(deliverableId),
  FOREIGN KEY(adminId) REFERENCES users(userId)
);
CREATE TABLE final_designs (
  orderId VARCHAR(50) PRIMARY KEY, deliverableId VARCHAR(50) NOT NULL UNIQUE,
  customerId VARCHAR(50) NOT NULL, approvedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(orderId,deliverableId) REFERENCES design_deliverables(orderId,deliverableId),
  FOREIGN KEY(orderId,customerId) REFERENCES orders(orderId,customerId)
);
-- Serialize customer decisions on the parent order. Internal returns never consume quota.
DELIMITER $$
CREATE TRIGGER ps_review_guard BEFORE INSERT ON design_reviews FOR EACH ROW
BEGIN
  DECLARE oid VARCHAR(50);
  DECLARE ownerId VARCHAR(50);
  DECLARE currentState VARCHAR(50);
  DECLARE usedCount INT;
  SELECT orderId INTO oid FROM design_deliverables WHERE deliverableId=NEW.deliverableId;
  SELECT customerId,orderStatus INTO ownerId,currentState FROM orders WHERE orderId=oid FOR UPDATE;
  IF ownerId IS NULL OR ownerId<>NEW.customerId OR currentState<>'waiting_customer_review'
     OR NOT EXISTS (SELECT 1 FROM admin_design_reviews WHERE deliverableId=NEW.deliverableId AND decision='passed')
     OR EXISTS (SELECT 1 FROM final_designs WHERE orderId=oid)
     OR EXISTS (SELECT 1 FROM design_reviews WHERE deliverableId=NEW.deliverableId)
     OR NEW.deliverableId<>(SELECT deliverableId FROM design_deliverables WHERE orderId=oid ORDER BY versionNumber DESC LIMIT 1)
  THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Not an eligible customer review'; END IF;
  IF NEW.reviewAction='revision' THEN
    SELECT COUNT(*) INTO usedCount FROM design_reviews r JOIN design_deliverables d ON d.deliverableId=r.deliverableId
      WHERE d.orderId=oid AND r.reviewAction='revision';
    IF usedCount>=3 OR NEW.comments IS NULL OR CHAR_LENGTH(TRIM(NEW.comments))=0
    THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Revision requires quota and a note'; END IF;
  END IF;
END$$
CREATE TRIGGER ps_final_guard BEFORE INSERT ON final_designs FOR EACH ROW
BEGIN
  IF NOT EXISTS(SELECT 1 FROM design_reviews r JOIN admin_design_reviews a ON a.deliverableId=r.deliverableId
    WHERE r.deliverableId=NEW.deliverableId AND r.customerId=NEW.customerId
    AND r.reviewAction='approved' AND a.decision='passed')
  THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Final design needs explicit approval'; END IF;
END$$
DELIMITER ;
CREATE TABLE notifications (
  notificationId VARCHAR(50) PRIMARY KEY, userId VARCHAR(50) NOT NULL, orderId VARCHAR(50),
  eventType VARCHAR(80) NOT NULL, message TEXT NOT NULL, readAt DATETIME,
  createdAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX ix_inbox(userId,readAt,createdAt),
  FOREIGN KEY(userId) REFERENCES users(userId), FOREIGN KEY(orderId) REFERENCES orders(orderId)
);

-- Exactly one customer per public thread, or one assignment per internal thread.
CREATE TABLE chat_threads (
  threadId VARCHAR(50) PRIMARY KEY, customerId VARCHAR(50) UNIQUE, assignmentId VARCHAR(50) UNIQUE,
  createdAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CHECK((customerId IS NULL) <> (assignmentId IS NULL)),
  UNIQUE(threadId,customerId),
  FOREIGN KEY(customerId) REFERENCES users(userId),
  FOREIGN KEY(assignmentId) REFERENCES designer_assignments(assignmentId)
);
CREATE TABLE chat_messages (
  messageId VARCHAR(50) PRIMARY KEY, threadId VARCHAR(50) NOT NULL, senderId VARCHAR(50) NOT NULL,
  orderId VARCHAR(50), orderOwnerId VARCHAR(50),
  message TEXT NOT NULL, attachmentURL TEXT, sentAt DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  CHECK((orderId IS NULL)=(orderOwnerId IS NULL)),
  FOREIGN KEY(threadId) REFERENCES chat_threads(threadId),
  FOREIGN KEY(senderId) REFERENCES users(userId),
  FOREIGN KEY(threadId,orderOwnerId) REFERENCES chat_threads(threadId,customerId),
  FOREIGN KEY(orderId,orderOwnerId) REFERENCES orders(orderId,customerId),
  INDEX ix_chat_history(threadId,sentAt,messageId), INDEX ix_chat_order(orderId,sentAt,messageId)
);
CREATE TABLE chat_reads (
  messageId VARCHAR(50) NOT NULL, userId VARCHAR(50) NOT NULL, readAt DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY(messageId,userId), FOREIGN KEY(messageId) REFERENCES chat_messages(messageId),
  FOREIGN KEY(userId) REFERENCES users(userId)
);
-- Enforce the sender scope for new writes. Server still authorizes each read and download.
DELIMITER $$
CREATE TRIGGER ps_sender_guard BEFORE INSERT ON chat_messages FOR EACH ROW
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM chat_threads t JOIN users u ON u.userId=NEW.senderId
    LEFT JOIN designer_assignments a ON a.assignmentId=t.assignmentId
    WHERE t.threadId=NEW.threadId AND (
      u.role='admin' OR (u.role='customer' AND t.customerId=u.userId)
      OR (u.role='designer' AND a.designerId=u.userId AND a.assignmentStatus IN ('assigned','in_progress'))
    )
  ) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Sender outside thread'; END IF;
END$$
CREATE TRIGGER ps_production_guard BEFORE UPDATE ON orders FOR EACH ROW
BEGIN
  IF NEW.orderStatus<>OLD.orderStatus AND NEW.orderStatus IN
    ('ready_for_production','in_production','ready_for_pickup','completed') THEN
    IF NEW.designService IS NULL OR NOT EXISTS (
      SELECT 1 FROM payments WHERE orderId=OLD.orderId AND paymentStatus='verified'
      AND amount=NEW.totalPrice AND paymentMethod='bank_transfer' AND proofURL IS NOT NULL AND verifiedBy IS NOT NULL
    ) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Missing service or verified payment'; END IF;
    IF NEW.designService='assisted' AND NOT EXISTS (
      SELECT 1 FROM final_designs WHERE orderId=OLD.orderId AND customerId=NEW.customerId
    ) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Customer approval required'; END IF;
    IF NEW.designService='self' AND NOT EXISTS (
      SELECT 1 FROM design_files WHERE orderId=OLD.orderId AND validationStatus='valid'
    ) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Validated file required'; END IF;
    IF (NEW.orderStatus='in_production' AND OLD.orderStatus<>'ready_for_production')
      OR (NEW.orderStatus='ready_for_pickup' AND OLD.orderStatus<>'in_production')
      OR (NEW.orderStatus='completed' AND OLD.orderStatus<>'ready_for_pickup')
    THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Invalid production sequence'; END IF;
  END IF;
END$$
DELIMITER ;
-- The v1 tables stay as a historical copy. Never expose ambiguous senders in a customer thread.
START TRANSACTION;
INSERT INTO chat_threads(threadId,customerId,createdAt)
SELECT MIN(d.discussionId),o.customerId,MIN(d.createdAt)
FROM discussions d JOIN orders o ON o.orderId=d.orderId GROUP BY o.customerId;
INSERT INTO chat_messages(messageId,threadId,senderId,orderId,orderOwnerId,message,attachmentURL,sentAt)
SELECT m.messageId,t.threadId,m.senderId,o.orderId,o.customerId,m.message,m.attachmentURL,m.sentAt
FROM discussion_messages m JOIN discussions d ON m.discussionId=d.discussionId
JOIN orders o ON d.orderId=o.orderId JOIN chat_threads t ON t.customerId=o.customerId
JOIN users u ON u.userId=m.senderId
WHERE u.role='admin' OR (u.role='customer' AND u.userId=o.customerId);
UPDATE printsir_v2_install SET completedAt=CURRENT_TIMESTAMP WHERE versionNo=2;
COMMIT;
SELECT m.messageId AS requiresManualReview FROM discussion_messages m
LEFT JOIN chat_messages c ON c.messageId=m.messageId WHERE c.messageId IS NULL;
