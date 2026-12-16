/** Plain-language "what happens now", by request status and by who is looking. */
const staff = {
    submitted: 'New request. Receive it to let the doctor know you are on it.',
    received: 'Start checking the request.',
    under_verification: 'Check the details, then approve, reject or ask the doctor.',
    for_clarification: 'Waiting for the doctor to reply in Messages.',
    approved: 'Approved. Start processing to upload the document.',
    processing: 'Upload the scan, check it, then publish it.',
    document_published: 'The doctor can open the document. Complete the request when you are done.',
    completed: 'All done. Close the request when nothing else is needed.',
    closed: 'This request is closed.',
    rejected: 'This request was rejected.',
    cancelled: 'The doctor cancelled this request.',
};
const doctor = {
    submitted: 'Sent to Medical Records. You will be notified when they receive it.',
    received: 'Medical Records has your request. Nothing to do for now.',
    under_verification: 'Medical Records is checking your request. Nothing to do for now.',
    for_clarification: 'Medical Records has a question. Reply in Messages to continue.',
    approved: 'Approved. Medical Records will prepare your document.',
    processing: 'Your document is being prepared.',
    document_published: 'Your document is ready. Open it below.',
    completed: 'This request is complete.',
    closed: 'This request is closed.',
    rejected: 'This request was rejected.',
    cancelled: 'You cancelled this request.',
};
const viewer = { ...staff, submitted: 'Waiting for Medical Records to receive it.', received: 'Waiting for verification.', under_verification: 'Medical Records is checking it.', approved: 'Waiting for processing.', processing: 'The document is being prepared.', document_published: 'The doctor can open the document.', for_clarification: 'Waiting for the doctor to reply.', completed: 'This request is complete.' };

/** canOpen: whether the doctor can open any document of the request right now. */
export function nextStep(status, role, canOpen) {
    if (status === 'document_published' && !canOpen) {
        return role === 'doctor' ? 'No document can be opened right now. Ask Medical Records in Messages.' : 'The doctor cannot open any document right now. See Documents below.';
    }
    return ({ medical_records: staff, doctor }[role] ?? viewer)[status];
}

/** Short label for lists of work waiting for Medical Records or the doctor. */
export const todo = {
    submitted: 'Receive',
    received: 'Start verification',
    under_verification: 'Approve or reject',
    for_clarification: 'Reply',
    approved: 'Start processing',
    processing: 'Upload and publish',
};
