package com.cable8mm.iapprobe;

import android.app.Activity;
import android.os.Bundle;
import android.util.Log;
import android.widget.Button;
import android.widget.LinearLayout;
import android.widget.ScrollView;
import android.widget.TextView;
import com.android.billingclient.api.BillingClient;
import com.android.billingclient.api.BillingClientStateListener;
import com.android.billingclient.api.BillingFlowParams;
import com.android.billingclient.api.BillingResult;
import com.android.billingclient.api.PendingPurchasesParams;
import com.android.billingclient.api.ProductDetails;
import com.android.billingclient.api.Purchase;
import com.android.billingclient.api.QueryProductDetailsParams;
import com.android.billingclient.api.QueryPurchasesParams;
import java.util.Collections;
import java.util.List;

/**
 * Buys test products and writes their purchase tokens to logcat. It never acknowledges or
 * consumes: the probe script does that on the server side.
 */
public class MainActivity extends Activity {
    private static final String TAG = "IapProbe";

    private BillingClient billing;
    private TextView output;
    private String scenario = "restored";

    @Override
    protected void onCreate(Bundle state) {
        super.onCreate(state);

        LinearLayout layout = new LinearLayout(this);
        layout.setOrientation(LinearLayout.VERTICAL);
        layout.setPadding(32, 96, 32, 96);

        button(layout, "1. Non-consumable", "non_consumable", "probe_non_consumable", null);
        button(layout, "2. Consumable", "consumable", "probe_consumable", null);
        button(layout, "3. Pending (pick the slow card)", "pending", "probe_pending", null);
        button(layout, "4. To be refunded", "refunded", "probe_consumable", null);
        button(layout, "5. Quantity 3, partial refund", "partial_refund", "probe_consumable", null);
        button(layout, "6. Leave unacknowledged", "unacknowledged", "probe_unacked", null);
        button(layout, "7. Subscription A", "subscription", "probe_sub_a", null);
        button(layout, "8. Replace A with B", "replacement", "probe_sub_b", "probe_sub_a");
        button(layout, "9. Subscription to be refunded", "refunded_subscription", "probe_sub_a", null);

        Button restore = new Button(this);
        restore.setText("Log owned purchases again");
        restore.setOnClickListener(view -> {
            scenario = "restored";
            restore(BillingClient.ProductType.INAPP);
            restore(BillingClient.ProductType.SUBS);
        });
        layout.addView(restore);

        output = new TextView(this);
        layout.addView(output);
        ScrollView scroll = new ScrollView(this);
        scroll.addView(layout);
        setContentView(scroll);

        billing = BillingClient.newBuilder(this)
                .setListener((result, purchases) -> {
                    show("purchase update: " + result.getResponseCode() + " " + result.getDebugMessage());
                    if (purchases != null) {
                        purchases.forEach(this::log);
                    }
                })
                .enablePendingPurchases(PendingPurchasesParams.newBuilder().enableOneTimeProducts().build())
                .enableAutoServiceReconnection()
                .build();
        billing.startConnection(new BillingClientStateListener() {
            @Override
            public void onBillingSetupFinished(BillingResult result) {
                show("billing setup: " + result.getResponseCode() + " " + result.getDebugMessage());
            }

            @Override
            public void onBillingServiceDisconnected() {
                show("billing disconnected");
            }
        });
    }

    private void button(LinearLayout layout, String label, String name, String productId, String replaces) {
        Button button = new Button(this);
        button.setText(label);
        button.setOnClickListener(view -> {
            scenario = name;
            if (replaces == null) {
                buy(productId, null);
            } else {
                replace(productId, replaces);
            }
        });
        layout.addView(button);
    }

    private void replace(String productId, String replaces) {
        billing.queryPurchasesAsync(
                QueryPurchasesParams.newBuilder().setProductType(BillingClient.ProductType.SUBS).build(),
                (result, purchases) -> {
                    for (Purchase purchase : purchases) {
                        if (purchase.getProducts().contains(replaces)) {
                            buy(productId, purchase.getPurchaseToken());
                            return;
                        }
                    }
                    show("buy " + replaces + " first");
                });
    }

    private void buy(String productId, String oldToken) {
        String type = productId.startsWith("probe_sub_")
                ? BillingClient.ProductType.SUBS
                : BillingClient.ProductType.INAPP;
        QueryProductDetailsParams query = QueryProductDetailsParams.newBuilder()
                .setProductList(Collections.singletonList(QueryProductDetailsParams.Product.newBuilder()
                        .setProductId(productId)
                        .setProductType(type)
                        .build()))
                .build();

        billing.queryProductDetailsAsync(query, (result, details) -> {
            List<ProductDetails> products = details.getProductDetailsList();
            if (products.isEmpty()) {
                show("product not found: " + productId + " " + result.getDebugMessage());
                return;
            }

            ProductDetails product = products.get(0);
            BillingFlowParams.ProductDetailsParams.Builder item =
                    BillingFlowParams.ProductDetailsParams.newBuilder().setProductDetails(product);
            if (product.getSubscriptionOfferDetails() != null) {
                item.setOfferToken(product.getSubscriptionOfferDetails().get(0).getOfferToken());
            }

            BillingFlowParams.Builder flow = BillingFlowParams.newBuilder()
                    .setProductDetailsParamsList(Collections.singletonList(item.build()));
            if (oldToken != null) {
                flow.setSubscriptionUpdateParams(BillingFlowParams.SubscriptionUpdateParams.newBuilder()
                        .setOldPurchaseToken(oldToken)
                        .build());
            }

            runOnUiThread(() -> billing.launchBillingFlow(this, flow.build()));
        });
    }

    private void restore(String type) {
        billing.queryPurchasesAsync(
                QueryPurchasesParams.newBuilder().setProductType(type).build(),
                (result, purchases) -> purchases.forEach(this::log));
    }

    private void log(Purchase purchase) {
        String productId = purchase.getProducts().get(0);
        Log.i(TAG, "PURCHASE " + scenario + " " + productId + " " + purchase.getPurchaseToken());
        show("logged " + scenario + " " + productId);
    }

    private void show(String message) {
        Log.i(TAG, message);
        runOnUiThread(() -> output.append(message + "\n"));
    }
}
