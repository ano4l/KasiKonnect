import { serve } from "https://deno.land/std@0.224.0/http/server.ts";
import { createClient } from "https://esm.sh/@supabase/supabase-js@2.107.0";
import { Resend } from "npm:resend@4.0.0";

const corsHeaders = {
  "Access-Control-Allow-Origin": "*",
  "Access-Control-Allow-Headers": "authorization, x-client-info, apikey, content-type"
};

serve(async (req) => {
  if (req.method === "OPTIONS") {
    return new Response("ok", { headers: corsHeaders });
  }

  try {
    const { order_id } = await req.json();
    if (!order_id) throw new Error("order_id is required");

    const supabaseUrl = Deno.env.get("SUPABASE_URL");
    const supabaseAnonKey = Deno.env.get("SUPABASE_ANON_KEY");
    const serviceRoleKey = Deno.env.get("SUPABASE_SERVICE_ROLE_KEY");
    const resendKey = Deno.env.get("RESEND_API_KEY");
    const from = Deno.env.get("ORDER_EMAIL_FROM") || "KasiKonnect <orders@example.com>";

    if (!supabaseUrl || !supabaseAnonKey || !serviceRoleKey || !resendKey) {
      throw new Error("Missing SUPABASE_URL, SUPABASE_ANON_KEY, SUPABASE_SERVICE_ROLE_KEY, or RESEND_API_KEY");
    }

    const authorization = req.headers.get("Authorization") || "";
    if (!authorization.toLowerCase().startsWith("bearer ")) {
      throw new Error("Authentication required");
    }

    const userClient = createClient(supabaseUrl, supabaseAnonKey, {
      global: { headers: { Authorization: authorization } }
    });
    const admin = createClient(supabaseUrl, serviceRoleKey);
    const resend = new Resend(resendKey);

    const { data: authData, error: authError } = await userClient.auth.getUser();
    if (authError || !authData.user) {
      throw new Error("Authentication required");
    }

    const { data: order, error } = await admin
      .from("orders")
      .select("*, buyer:profiles!orders_buyer_id_fkey(full_name,student_email), order_items(*)")
      .eq("id", order_id)
      .single();

    if (error) throw error;
    if (order.buyer_id !== authData.user.id) throw new Error("You can only send confirmation email for your own order");
    if (!order?.buyer?.student_email) throw new Error("Buyer email not found");

    const sellerIds = unique((order.order_items || []).map((item: any) => item.seller_id).filter(Boolean));
    const { data: sellers, error: sellersError } = sellerIds.length
      ? await admin.from("profiles").select("id,full_name,student_email").in("id", sellerIds)
      : { data: [], error: null };

    if (sellersError) throw sellersError;

    const sendJobs = [resend.emails.send({
      from,
      to: order.buyer.student_email,
      subject: `KasiKonnect order ${order.id} confirmed`,
      html: renderOrderConfirmation(order)
    })];

    const sellerMap = new Map((sellers || []).map((seller: any) => [seller.id, seller]));
    for (const sellerId of sellerIds) {
      const seller = sellerMap.get(sellerId);
      if (!seller?.student_email) continue;
      const sellerItems = (order.order_items || []).filter((item: any) => item.seller_id === sellerId);
      sendJobs.push(resend.emails.send({
        from,
        to: seller.student_email,
        subject: `New KasiKonnect order ${order.id}`,
        html: renderSellerNotification(order, seller, sellerItems)
      }));
    }

    await Promise.all(sendJobs);

    return Response.json({ ok: true, emails_sent: sendJobs.length }, { headers: corsHeaders });
  } catch (error) {
    return Response.json({ ok: false, error: error.message }, { status: 400, headers: corsHeaders });
  }
});

function renderOrderConfirmation(order: any) {
  const itemRows = (order.order_items || [])
    .map((item: any) => `
      <tr>
        <td style="padding:12px;border-bottom:1px solid #d9e0e3;">${escapeHtml(item.title)} x ${item.quantity}</td>
        <td align="right" style="padding:12px;border-bottom:1px solid #d9e0e3;">${formatZar(item.line_total)}</td>
      </tr>
    `)
    .join("");

  return `<!doctype html>
<html lang="en">
<body style="margin:0;background:#eef3f4;color:#070707;font-family:Arial,Helvetica,sans-serif;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#eef3f4;padding:28px 0;">
    <tr><td align="center">
      <table role="presentation" width="620" cellspacing="0" cellpadding="0" style="width:620px;max-width:calc(100% - 28px);background:#ffffff;border:1px solid #d9e0e3;border-radius:8px;overflow:hidden;">
        <tr><td style="padding:28px;background:#070707;color:#ffffff;">
          <div style="font-weight:800;font-style:italic;font-size:22px;">KasiKonnect</div>
          <h1 style="margin:24px 0 0;font-size:38px;line-height:1;">Order confirmed</h1>
        </td></tr>
        <tr><td style="padding:28px;">
          <p style="margin:0 0 16px;">Hi ${escapeHtml(order.buyer.full_name)}, your order ${order.id} has been placed.</p>
          <p style="margin:0 0 18px;color:#555;">Payment method: <strong>${escapeHtml(order.payment_method)}</strong><br>Delivery method: <strong>${escapeHtml(order.delivery_method)}</strong><br>Payment reference: <strong>${escapeHtml(order.payment_reference || order.id)}</strong></p>
          <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;margin:20px 0;">
            ${itemRows}
          </table>
          <p style="margin:20px 0 0;font-size:22px;font-weight:800;">Total: ${formatZar(order.total_amount)}</p>
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>`;
}

function renderSellerNotification(order: any, seller: any, items: any[]) {
  const itemRows = items
    .map((item: any) => `
      <tr>
        <td style="padding:12px;border-bottom:1px solid #d9e0e3;">${escapeHtml(item.title)} x ${item.quantity}</td>
        <td align="right" style="padding:12px;border-bottom:1px solid #d9e0e3;">${formatZar(item.line_total)}</td>
      </tr>
    `)
    .join("");

  const sellerTotal = items.reduce((sum, item) => sum + Number(item.line_total || 0), 0);

  return `<!doctype html>
<html lang="en">
<body style="margin:0;background:#eef3f4;color:#070707;font-family:Arial,Helvetica,sans-serif;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#eef3f4;padding:28px 0;">
    <tr><td align="center">
      <table role="presentation" width="620" cellspacing="0" cellpadding="0" style="width:620px;max-width:calc(100% - 28px);background:#ffffff;border:1px solid #d9e0e3;border-radius:8px;overflow:hidden;">
        <tr><td style="padding:28px;background:#070707;color:#ffffff;">
          <div style="font-weight:800;font-style:italic;font-size:22px;">KasiKonnect</div>
          <h1 style="margin:24px 0 0;font-size:38px;line-height:1;">New order</h1>
        </td></tr>
        <tr><td style="padding:28px;">
          <p style="margin:0 0 16px;">Hi ${escapeHtml(seller.full_name || "Seller")}, ${escapeHtml(order.buyer.full_name || "A buyer")} placed an order with your listing.</p>
          <p style="margin:0 0 18px;color:#555;">Order: <strong>${escapeHtml(order.id)}</strong><br>Delivery: <strong>${escapeHtml(order.delivery_method)}</strong><br>Payment: <strong>${escapeHtml(order.payment_method)}</strong><br>Reference: <strong>${escapeHtml(order.payment_reference || order.id)}</strong></p>
          <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;margin:20px 0;">
            ${itemRows}
          </table>
          <p style="margin:20px 0 0;font-size:22px;font-weight:800;">Your items: ${formatZar(sellerTotal)}</p>
          <p style="margin:18px 0 0;color:#555;">Contact the buyer to confirm collection, delivery, or COD arrangements before handover.</p>
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>`;
}

function formatZar(value: number) {
  return new Intl.NumberFormat("en-ZA", {
    style: "currency",
    currency: "ZAR"
  }).format(Number(value || 0));
}

function escapeHtml(value: unknown) {
  return String(value ?? "")
    .replaceAll("&", "&amp;")
    .replaceAll("<", "&lt;")
    .replaceAll(">", "&gt;")
    .replaceAll('"', "&quot;")
    .replaceAll("'", "&#039;");
}

function unique<T>(values: T[]) {
  return [...new Set(values)];
}
